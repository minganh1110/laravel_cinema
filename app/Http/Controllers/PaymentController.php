<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class PaymentController extends Controller
{

    public function ticketPayment(Request $request)
    {
        $ticket = Ticket::find($request->ticket_id);
        $ticket->holdState = false;
        $ticket->totalPrice = $request->totalPrice;
        $ticket->save();
        session(['payment_point_' . $ticket->code => (int) $request->point]);

        return response('', 200);
    }

    public function create(Request $request)
    {
        $ticket = Ticket::find($request->ticket_id);
        $vnp_TmnCode = "EW39U6I1"; //Mã định danh merchant kết nối (Terminal Id)
        $vnp_HashSecret = "5NIYLTDYVRAYLQKM1DFHICJ6GS8O91YL"; //Secret key
        $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
        $vnp_Returnurl = $request->getSchemeAndHttpHost() . "/payment/result?point=" . $request->point . '&hasDiscount=' . $request->hasDiscount;

        //Expire
        $startTime = date("YmdHis");
        $expire = date('YmdHis', strtotime('+' . $request->time . 'minutes', strtotime($startTime)));

        $vnp_TxnRef = $ticket->code; //Mã giao dịch thanh toán tham chiếu của merchant
        $vnp_Amount = $ticket->totalPrice; // Số tiền thanh toán
        $vnp_Locale = $request->language; //Ngôn ngữ chuyển hướng thanh toán
        $vnp_BankCode = $request->bankCode; //Mã phương thức thanh toán
        $vnp_IpAddr = $_SERVER['REMOTE_ADDR']; //IP Khách hàng thanh toán


        $inputData = array(
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $vnp_TmnCode,
            "vnp_Amount" => $vnp_Amount * 100,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $vnp_IpAddr,
            "vnp_Locale" => $vnp_Locale,
            "vnp_OrderInfo" => "Thanh toan GD:" . $vnp_TxnRef,
            "vnp_OrderType" => "other",
            "vnp_ReturnUrl" => $vnp_Returnurl,
            "vnp_TxnRef" => $vnp_TxnRef,
            "vnp_ExpireDate" => $expire,
        );

        if (isset($vnp_BankCode) && $vnp_BankCode != "") {
            $inputData['vnp_BankCode'] = $vnp_BankCode;
        }

        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }

        $vnp_Url = $vnp_Url . "?" . $query;
        if (isset($vnp_HashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret); //
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }
        return redirect($vnp_Url);
    }

    public function handleResult(Request $request)
    {

        // Tìm vé dựa trên mã giao dịch
        $ticket = Ticket::where('code', $request->vnp_TxnRef)->first();
        if (!$ticket) {
            return redirect('/');
        }
        // Xử lý kết quả giao dịch dựa trên mã phản hồi
        switch ($request->vnp_ResponseCode) {
            case '00':
                // Đánh dấu vé là đã thanh toán (hasPaid là true).
                // Nếu vé có mã giảm giá (hasDiscount không phải là 'false'), đánh dấu vé là có giảm giá (hasDiscount là true).
                $ticket->hasPaid = true;
                $discount = null;
                if ($request->hasDiscount != 'false') {
                    Discount::deactivateExpired();

                    $ticket->load('schedule.room');
                    $discount = Discount::where('id', $request->hasDiscount)
                        ->where(function ($query) use ($ticket) {
                            $query->where('theater_id', optional(optional($ticket->schedule)->room)->theater_id)
                                ->orWhereNull('theater_id');
                        })
                        ->where('status', 1)
                        ->where('quantity', '>', 0)
                        ->first();
                }
                if ($discount) {
                    $ticket->hasDiscount = true;
                }
                $ticket->save();
                // Tính điểm thưởng cho người dùng dựa trên tổng số tiền thanh toán
                $user = Auth::user();
                $money_payment = 0;
                foreach ($user['ticket'] as $userTicket) {
                    $money_payment += $userTicket['totalPrice'];
                }
                if ($money_payment < 4000000) {
                    $point = ($ticket['totalPrice']) * 5 / 100;
                } else {
                    $point = ($ticket['totalPrice']) * 10 / 100;
                }
                $pointUsed = (int) session('payment_point_' . $ticket->code, (int) $request->point);
                if ($pointUsed > 0) {
                    if ($pointUsed > $user->point) {
                        $pointUsed = $user->point;
                    }
                    $user->point -= $pointUsed;
                }
                // Nếu vé không có mã giảm giá (hasDiscount là 'false'), cập nhật điểm thưởng cho người dùng.
                if ($request->hasDiscount == 'false') {
                    $user->point += $point;
                } elseif ($discount) {
                    $discount->quantity--;
                    $discount->save();
                }

                $user->save();
                session()->forget('payment_point_' . $ticket->code);

                // Gửi email vé cho khách hàng kèm link xem vé trực tuyến
                if (!empty($user->email) && $user->email_verified == true) {
                    $ticket->load(['schedule.movie', 'schedule.room.theater', 'ticketSeats']);
                    $link_ticket = $request->getSchemeAndHttpHost() . '/tickets/completed/' . $ticket->id;
                    try {
                        Mail::send('web.pages.ticket_info_mail', [
                            'name' => $user->fullName,
                            'ticket' => $ticket,
                            'link_ticket' => $link_ticket,
                        ], function ($email) use ($user, $ticket) {
                            $email->subject('Vé xem phim #' . $ticket->code . ' tại TheSun');
                            $email->to($user->email);
                        });
                    } catch (\Throwable $e) {
                        // Không chặn luồng thanh toán nếu gửi mail thất bại
                        report($e);
                    }
                }

                // Chuyển hướng người dùng đến trang hoàn tất vé
                return redirect()->action([WebController::class, 'ticketCompleted'], $ticket->id);
            default:
                // Xử lý trường hợp giao dịch không thành công
                Ticket::where('code', $request->vnp_TxnRef)->delete();
                return redirect('/');
        }
    }
}
