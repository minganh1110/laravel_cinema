<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Price;
use App\Models\Schedule;
use App\Models\SeatType;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    public function ask(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $message = trim($request->input('message'));
        $directReply = $this->getDirectIntentReply($message, $request);
        if ($directReply !== null) {
            return response()->json(['reply' => $directReply], 200);
        }

        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model', 'gemini-2.0-flash');

        if (!$apiKey) {
            return response()->json([
                'reply' => 'Chatbot chưa được cấu hình API key. Vui lòng liên hệ quản trị viên.',
            ], 200);
        }

        $context = $this->buildCinemaContext();

        $systemPrompt = "Bạn là trợ lý CSKH rạp phim. "
            . "Chỉ dùng dữ liệu trong CONTEXT để trả lời. "
            . "Nếu thông tin không có trong CONTEXT, nói rõ chưa có dữ liệu và hướng dẫn khách kiểm tra lịch chiếu trên website. "
            . "Trả lời bằng tiếng Việt, ngắn gọn, dễ hiểu, không bịa đặt.";

        $prompt = $systemPrompt
            . "\n\nCONTEXT:\n" . $context
            . "\n\nCÂU HỎI KHÁCH:\n" . $message;

        try {
            $response = $this->callGeminiWithFallback($apiKey, $model, $prompt);

            if (!$response->successful()) {
                Log::warning('Gemini API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'reply' => $this->fallbackReplyFromDatabase($message),
                ], 200);
            }

            $json = $response->json();
            $reply = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;

            if (!$reply) {
                return response()->json([
                    'reply' => $this->fallbackReplyFromDatabase($message),
                ], 200);
            }

            return response()->json([
                'reply' => trim($reply),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Chatbot exception', ['message' => $e->getMessage()]);

            return response()->json([
                'reply' => $this->fallbackReplyFromDatabase($message),
            ], 200);
        }
    }

    private function getDirectIntentReply(string $message, Request $request): ?string
    {
        $q = mb_strtolower($message);

        if (
            str_contains($q, 'lịch sử giao dịch') ||
            str_contains($q, 'lich su giao dich') ||
            str_contains($q, 'giao dịch của tôi') ||
            str_contains($q, 'giao dich cua toi') ||
            str_contains($q, 'vé của tôi') ||
            str_contains($q, 've cua toi') ||
            str_contains($q, 'đơn hàng của tôi') ||
            str_contains($q, 'don hang cua toi')
        ) {
            if (!Auth::check()) {
                return 'Bạn cần đăng nhập để xem lịch sử giao dịch của mình.';
            }

            $user = $request->user();
            $tickets = Ticket::with([
                'schedule.movie:id,name',
                'schedule.room.theater:id,name',
                'ticketSeats:ticket_id,row,col',
            ])
                ->where('user_id', $user->id)
                ->where('hasPaid', 1)
                ->orderByDesc('created_at')
                ->take(5)
                ->get();

            if ($tickets->isEmpty()) {
                return 'Bạn chưa có giao dịch vé đã thanh toán.';
            }

            $lines = ['5 giao dịch gần nhất của bạn:'];
            foreach ($tickets as $i => $t) {
                $movie = $t->schedule->movie->name ?? 'N/A';
                $theater = $t->schedule->room->theater->name ?? 'N/A';
                $date = $t->schedule->date ?? 'N/A';
                $time = $t->schedule->startTime ?? 'N/A';
                $price = (int) ($t->totalPrice ?? 0);
                $seats = $t->ticketSeats->map(function ($s) {
                    return $s->row . '-' . $s->col;
                })->implode(', ');
                if ($seats === '') {
                    $seats = 'N/A';
                }

                $lines[] = ($i + 1) . '. ' . $movie
                    . ' | ' . $date . ' ' . $time
                    . ' | ' . $theater
                    . ' | Ghế: ' . $seats
                    . ' | Tổng: ' . number_format($price, 0, ',', '.') . ' VND';
            }

            return implode("\n", $lines);
        }

        if (
            str_contains($q, 'cách đặt vé') ||
            str_contains($q, 'cach dat ve') ||
            str_contains($q, 'đặt vé') ||
            str_contains($q, 'dat ve') ||
            str_contains($q, 'mua vé') ||
            str_contains($q, 'mua ve')
        ) {
            return implode("\n", [
                'Cách đặt vé trên website:',
                '1. Chọn phim ở trang Phim hoặc Lịch chiếu.',
                '2. Chọn rạp, ngày chiếu và suất chiếu.',
                '3. Chọn ghế và combo (nếu muốn).',
                '4. Đăng nhập để tiếp tục thanh toán.',
                '5. Nhập mã giảm giá (nếu có) và thanh toán.',
                '6. Vé sẽ hiển thị trong hồ sơ, dùng mã vé để quét vào rạp.',
            ]);
        }

        if (
            str_contains($q, 'vị trí ghế') ||
            str_contains($q, 'vi tri ghe') ||
            str_contains($q, 'loại ghế') ||
            str_contains($q, 'loai ghe') ||
            str_contains($q, 'ghế vip') ||
            str_contains($q, 'ghe vip') ||
            str_contains($q, 'giá ghế') ||
            str_contains($q, 'gia ghe')
        ) {
            $basePrice = Price::where('generation', 'vtt')->orderBy('price', 'asc')->value('price');
            $basePrice = (int) ($basePrice ?? 0);
            $seatTypes = SeatType::orderBy('id', 'asc')->get(['name', 'surcharge']);

            if ($seatTypes->isEmpty()) {
                return 'Hiện chưa có dữ liệu loại ghế để tính giá theo vị trí.';
            }

            $lines = ['Giá vé theo vị trí/loại ghế (tham khảo):'];
            if ($basePrice > 0) {
                $lines[] = '- Giá cơ bản (VTT thấp nhất): ' . number_format($basePrice, 0, ',', '.') . ' VND';
            }
            foreach ($seatTypes as $st) {
                $surcharge = (int) $st->surcharge;
                $total = $basePrice + $surcharge;
                $lines[] = '- ' . $st->name . ': +' . number_format($surcharge, 0, ',', '.') . ' => ' . number_format($total, 0, ',', '.') . ' VND';
            }
            $lines[] = 'Lưu ý: giá thực tế còn phụ thuộc ngày/giờ chiếu và loại phòng.';

            return implode("\n", $lines);
        }

        return null;
    }

    private function callGeminiWithFallback(string $apiKey, string $preferredModel, string $prompt)
    {
        $candidates = $this->resolveModels($apiKey, $preferredModel);
        $apiVersions = ['v1beta', 'v1'];

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 350,
            ],
        ];

        $lastResponse = null;

        foreach ($apiVersions as $version) {
            foreach ($candidates as $modelName) {
                $response = Http::timeout(25)->post(
                    "https://generativelanguage.googleapis.com/{$version}/models/{$modelName}:generateContent?key={$apiKey}",
                    $payload
                );

                $lastResponse = $response;

                if ($response->successful()) {
                    return $response;
                }

                if ($response->status() !== 404) {
                    return $response;
                }
            }
        }

        return $lastResponse;
    }

    private function resolveModels(string $apiKey, string $preferredModel): array
    {
        $models = [];

        foreach (['v1beta', 'v1'] as $version) {
            $listResponse = Http::timeout(15)->get(
                "https://generativelanguage.googleapis.com/{$version}/models?key={$apiKey}"
            );

            if (!$listResponse->successful()) {
                continue;
            }

            $items = $listResponse->json('models', []);
            foreach ($items as $item) {
                $name = $item['name'] ?? '';
                $supported = $item['supportedGenerationMethods'] ?? [];

                if (!in_array('generateContent', $supported, true)) {
                    continue;
                }

                if (str_starts_with($name, 'models/')) {
                    $name = substr($name, 7);
                }

                $models[] = $name;
            }

            if (!empty($models)) {
                break;
            }
        }

        return array_values(array_unique(array_filter(array_merge([
            $preferredModel,
            'gemini-2.0-flash',
            'gemini-2.0-flash-lite',
            'gemini-1.5-flash-latest',
        ], $models))));
    }

    private function buildCinemaContext(): string
    {
        $today = Carbon::today()->format('Y-m-d');

        $moviesShowing = Movie::where('status', 1)
            ->where('releaseDate', '<=', $today)
            ->where('endDate', '>=', $today)
            ->orderBy('releaseDate', 'desc')
            ->take(20)
            ->get(['id', 'name', 'releaseDate', 'endDate']);

        $moviesSoon = Movie::where('status', 1)
            ->where('releaseDate', '>', $today)
            ->orderBy('releaseDate', 'asc')
            ->take(20)
            ->get(['id', 'name', 'releaseDate']);

        $schedules = Schedule::with(['movie:id,name', 'room:id,name,theater_id', 'room.theater:id,name,city'])
            ->where('status', 1)
            ->where('date', '>=', $today)
            ->orderBy('date', 'asc')
            ->orderBy('startTime', 'asc')
            ->take(80)
            ->get();

        $prices = Price::orderBy('generation', 'asc')
            ->orderBy('day', 'asc')
            ->orderBy('after', 'asc')
            ->get(['generation', 'day', 'after', 'price']);

        $context = [];
        $context[] = "Ngày hiện tại: {$today}";
        $context[] = 'Phim đang chiếu:';
        foreach ($moviesShowing as $movie) {
            $context[] = "- {$movie->name} (từ {$movie->releaseDate} đến {$movie->endDate})";
        }

        $context[] = 'Phim sắp chiếu:';
        foreach ($moviesSoon as $movie) {
            $context[] = "- {$movie->name} (khởi chiếu {$movie->releaseDate})";
        }

        $context[] = 'Lịch chiếu sắp tới:';
        foreach ($schedules as $s) {
            $movieName = $s->movie->name ?? 'N/A';
            $roomName = $s->room->name ?? 'N/A';
            $theaterName = $s->room->theater->name ?? 'N/A';
            $city = $s->room->theater->city ?? 'N/A';
            $context[] = "- {$movieName} | {$s->date} {$s->startTime} | {$theaterName} ({$city}) | {$roomName}";
        }

        $context[] = 'Bảng giá cơ bản:';
        foreach ($prices as $price) {
            $context[] = "- {$price->generation} | {$price->day} | sau {$price->after}: {$price->price} VND";
        }

        return implode("\n", $context);
    }

    private function fallbackReplyFromDatabase(string $message): string
    {
        $q = mb_strtolower($message);
        $today = Carbon::today()->format('Y-m-d');

        if (
            str_contains($q, 'cách đặt vé') ||
            str_contains($q, 'cach dat ve') ||
            str_contains($q, 'đặt vé') ||
            str_contains($q, 'dat ve') ||
            str_contains($q, 'mua vé') ||
            str_contains($q, 'mua ve')
        ) {
            return implode("\n", [
                'Cách đặt vé trên website:',
                '1. Chọn phim ở trang Phim hoặc Lịch chiếu.',
                '2. Chọn rạp, ngày chiếu và suất chiếu phù hợp.',
                '3. Chọn ghế và combo (nếu muốn).',
                '4. Đăng nhập tài khoản để tiếp tục thanh toán.',
                '5. Nhập mã giảm giá (nếu có) và xác nhận thanh toán.',
                '6. Sau khi thanh toán thành công, vé sẽ hiển thị trong hồ sơ và có mã để quét vào rạp.',
            ]);
        }

        if (
            str_contains($q, 'nội dung phim') ||
            str_contains($q, 'noi dung phim') ||
            str_contains($q, 'giới thiệu phim') ||
            str_contains($q, 'gioi thieu phim') ||
            str_contains($q, 'review phim')
        ) {
            $movie = $this->findMovieFromMessage($q);
            if (!$movie) {
                return 'Mình chưa xác định được phim bạn muốn xem nội dung. Bạn nhập lại dạng: nội dung phim + tên phim.';
            }

            $desc = trim((string) $movie->description);
            if ($desc === '') {
                return 'Hiện chưa có mô tả nội dung cho phim "' . $movie->name . '". Bạn vui lòng xem trailer/thông tin chi tiết ở trang phim.';
            }

            if (mb_strlen($desc) > 700) {
                $desc = mb_substr($desc, 0, 700) . '...';
            }

            return "Nội dung phim \"" . $movie->name . "\":\n" . $desc;
        }

        if (str_contains($q, 'lịch chiếu') || str_contains($q, 'lich chieu')) {
            $movie = $this->findMovieFromMessage($q);

            if (!$movie) {
                return 'Mình chưa xác định được tên phim cần xem lịch chiếu. Bạn nhập lại dạng: lịch chiếu phim + tên phim.';
            }

            $schedules = Schedule::with(['room:id,name,theater_id', 'room.theater:id,name,city'])
                ->where('movie_id', $movie->id)
                ->where('status', 1)
                ->where('date', '>=', $today)
                ->orderBy('date', 'asc')
                ->orderBy('startTime', 'asc')
                ->take(12)
                ->get();

            if ($schedules->isEmpty()) {
                return 'Hiện chưa có lịch chiếu sắp tới cho phim "' . $movie->name . '".';
            }

            $lines = ['Lịch chiếu gần nhất của "' . $movie->name . '":'];
            foreach ($schedules as $s) {
                $theater = $s->room->theater->name ?? 'N/A';
                $city = $s->room->theater->city ?? 'N/A';
                $room = $s->room->name ?? 'N/A';
                $lines[] = '- ' . $s->date . ' ' . $s->startTime . ' | ' . $theater . ' (' . $city . ') | ' . $room;
            }

            return implode("\n", $lines);
        }

        if (
            str_contains($q, 'vị trí ghế') ||
            str_contains($q, 'vi tri ghe') ||
            str_contains($q, 'loại ghế') ||
            str_contains($q, 'loai ghe') ||
            str_contains($q, 'ghế vip') ||
            str_contains($q, 'ghe vip') ||
            str_contains($q, 'giá ghế') ||
            str_contains($q, 'gia ghe')
        ) {
            $basePrice = Price::where('generation', 'vtt')
                ->orderBy('price', 'asc')
                ->value('price');
            $basePrice = (int) ($basePrice ?? 0);

            $seatTypes = SeatType::orderBy('id', 'asc')->get(['name', 'surcharge']);
            if ($seatTypes->isEmpty()) {
                return 'Hiện chưa có dữ liệu loại ghế để tính giá theo vị trí.';
            }

            $lines = ['Giá vé theo vị trí/loại ghế (tham khảo):'];
            if ($basePrice > 0) {
                $lines[] = '- Giá cơ bản (VTT thấp nhất): ' . number_format($basePrice, 0, ',', '.') . ' VND';
            } else {
                $lines[] = '- Chưa lấy được giá cơ bản, chỉ hiển thị phụ phí theo ghế.';
            }

            foreach ($seatTypes as $st) {
                $surcharge = (int) $st->surcharge;
                $total = $basePrice + $surcharge;
                if ($basePrice > 0) {
                    $lines[] = '- ' . $st->name . ': +' . number_format($surcharge, 0, ',', '.') . ' => ' . number_format($total, 0, ',', '.') . ' VND';
                } else {
                    $lines[] = '- ' . $st->name . ': phụ phí +' . number_format($surcharge, 0, ',', '.') . ' VND';
                }
            }
            $lines[] = 'Lưu ý: giá thực tế còn phụ thuộc ngày chiếu, giờ chiếu và loại phòng.';

            return implode("\n", $lines);
        }

        if (
            str_contains($q, 'xem nhiều nhất') ||
            str_contains($q, 'xem nhieu nhat') ||
            str_contains($q, 'phim hot') ||
            str_contains($q, 'phim nổi bật') ||
            str_contains($q, 'phim noi bat') ||
            str_contains($q, 'top phim')
        ) {
            $top = Ticket::query()
                ->selectRaw('movies.name as movie_name, COUNT(tickets.id) as total_tickets')
                ->join('schedules', 'tickets.schedule_id', '=', 'schedules.id')
                ->join('movies', 'schedules.movie_id', '=', 'movies.id')
                ->where('tickets.hasPaid', 1)
                ->groupBy('movies.id', 'movies.name')
                ->orderByDesc('total_tickets')
                ->limit(5)
                ->get();

            if ($top->isEmpty()) {
                return 'Hiện chưa có dữ liệu vé đã thanh toán để thống kê phim được xem nhiều nhất.';
            }

            $lines = ['Top phim được xem nhiều nhất (theo vé đã bán):'];
            foreach ($top as $idx => $row) {
                $rank = $idx + 1;
                $lines[] = $rank . '. ' . $row->movie_name . ' - ' . $row->total_tickets . ' vé';
            }
            return implode("\n", $lines);
        }

        if (str_contains($q, 'sắp chiếu') || str_contains($q, 'sap chieu')) {
            $moviesSoon = Movie::where('status', 1)
                ->where('releaseDate', '>', $today)
                ->orderBy('releaseDate', 'asc')
                ->take(10)
                ->get(['name', 'releaseDate']);

            if ($moviesSoon->isEmpty()) {
                return 'Hiện chưa có dữ liệu phim sắp chiếu.';
            }

            $lines = ['Phim sắp chiếu:'];
            foreach ($moviesSoon as $m) {
                $lines[] = '- ' . $m->name . ' (khởi chiếu ' . $m->releaseDate . ')';
            }
            return implode("\n", $lines);
        }

        if (str_contains($q, 'giá vé') || str_contains($q, 'gia ve') || str_contains($q, 'giá')) {
            $prices = Price::orderBy('generation', 'asc')
                ->orderBy('day', 'asc')
                ->orderBy('after', 'asc')
                ->take(12)
                ->get(['generation', 'day', 'after', 'price']);

            if ($prices->isEmpty()) {
                return 'Hiện chưa có dữ liệu giá vé.';
            }

            $lines = ['Giá vé tham khảo:'];
            foreach ($prices as $p) {
                $lines[] = '- ' . $p->generation . ' | ' . $p->day . ' | sau ' . $p->after . ': ' . $p->price . ' VND';
            }
            return implode("\n", $lines);
        }

        if (str_contains($q, 'dang chieu') || str_contains($q, 'đang chiếu') || str_contains($q, 'phim')) {
            $movies = Movie::where('status', 1)
                ->where('releaseDate', '<=', $today)
                ->where('endDate', '>=', $today)
                ->orderBy('releaseDate', 'desc')
                ->take(10)
                ->pluck('name')
                ->toArray();

            if (empty($movies)) {
                return 'Hiện chưa có dữ liệu phim đang chiếu. Bạn vui lòng xem mục Phim trên website.';
            }

            return "Phim đang chiếu hiện tại:\n- " . implode("\n- ", $movies);
        }

        return 'Mình đang gặp lỗi kết nối AI. Bạn thử hỏi ngắn hơn: phim đang chiếu, lịch chiếu hôm nay, hoặc giá vé.';
    }

    private function findMovieFromMessage(string $q): ?Movie
    {
        $normalized = preg_replace('/\s+/', ' ', trim($q));
        $movie = Movie::where('status', 1)
            ->whereRaw('LOWER(name) like ?', ['%' . $normalized . '%'])
            ->first();

        if ($movie) {
            return $movie;
        }

        $tokens = preg_split('/\s+/', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $normalized));
        $tokens = array_values(array_filter($tokens, function ($t) {
            return mb_strlen($t) >= 3 && !in_array($t, [
                'lich',
                'chieu',
                'lịch',
                'chiếu',
                'phim',
                'cua',
                'của',
                'noi',
                'dung',
                'nội',
                'dung',
                'gioi',
                'thieu',
                'giới',
                'thiệu',
                'review',
                'cach',
                'dat',
                've',
                'cách',
                'đặt',
                'vé',
            ]);
        }));

        foreach ($tokens as $token) {
            $movie = Movie::where('status', 1)
                ->whereRaw('LOWER(name) like ?', ['%' . mb_strtolower($token) . '%'])
                ->first();
            if ($movie) {
                return $movie;
            }
        }

        return null;
    }
}

