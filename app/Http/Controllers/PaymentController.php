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

        return response('', 200);
    }

    public function create(Request $request)
    {
        $ticket = Ticket::find($request->ticket_id);
        $vnp_TmnCode = "6JQZ09G6"; //Mã định danh merchant kết nối (Terminal Id)
        $vnp_HashSecret = "QCTWPIWUGYNUJNXJAJMQKHUBCXZMDZXU"; //Secret key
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
        $ticket = Ticket::where('code', $request->vnp_TxnRef)->get()->first();
        // Xử lý kết quả giao dịch dựa trên mã phản hồi
        switch ($request->vnp_ResponseCode) {
            case '00':
                // Đánh dấu vé là đã thanh toán (hasPaid là true).
                // Nếu vé có mã giảm giá (hasDiscount không phải là 'false'), đánh dấu vé là có giảm giá (hasDiscount là true).
                $ticket->hasPaid = true;
                if ($request->hasDiscount != 'false') {
                    $ticket->hasDiscount = true;
                }
                $ticket->save();
                // Tính điểm thưởng cho người dùng dựa trên tổng số tiền thanh toán
                $user = Auth::user();
                $money_payment = 0;
                foreach ($user['ticket'] as $ticket) {
                    $money_payment += $ticket['totalPrice'];
                }
                if ($money_payment < 4000000) {
                    $point = ($ticket['totalPrice']) * 5 / 100;
                } else {
                    $point = ($ticket['totalPrice']) * 10 / 100;
                }
                // Nếu vé không có mã giảm giá (hasDiscount là 'false'), cập nhật điểm thưởng cho người dùng.
                if ($request->hasDiscount == 'false') {
                    $user->point += $point;
                } else {
                    $discount  = Discount::find($request->hasDiscount);
                    $discount->quantity--;
                    $discount->save();
                }

                $user->save();
                // Chuyển hướng người dùng đến trang hoàn tất vé
                return redirect()->action([WebController::class, 'ticketCompleted'], $ticket->id);
            default:
                // Xử lý trường hợp giao dịch không thành công
                Ticket::where('code', $request->vnp_TxnRef)->delete();
                return redirect('/');
        }
    }
}
