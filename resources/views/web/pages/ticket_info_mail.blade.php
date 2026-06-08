<div style="max-width: 600px; margin: 0 auto; font-family: Arial, Helvetica, sans-serif; color: #333;">
    <h2 style="text-align: center; color: #d83565;">Xin chào {{ $name }}</h2>
    <p style="text-align: center;">Cảm ơn bạn đã đặt vé tại <strong>TheSun</strong>. Dưới đây là thông tin vé của bạn, vui lòng mang vé (mã QR) cho nhân viên để vào rạp.</p>

    <table style="width: 100%; border-collapse: collapse; margin: 20px 0; border: 1px solid #ddd;">
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Mã vé</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;">#{{ $ticket->code }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Phim</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;">{{ $ticket->schedule->movie->name }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Rạp</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">{{ $ticket->schedule->room->theater->name }} - {{ $ticket->schedule->room->theater->city }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Phòng chiếu</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">{{ $ticket->schedule->room->name }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Ngày chiếu</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">{{ date('d/m/Y', strtotime($ticket->schedule->date)) }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Giờ chiếu</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">{{ date('H:i', strtotime($ticket->schedule->startTime)) }} - {{ date('H:i', strtotime($ticket->schedule->endTime)) }}</td>
        </tr>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #eee; color: #888;">Ghế</td>
            <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;">
                @foreach ($ticket->ticketSeats as $seat){{ $loop->first ? '' : ', ' }}{{ $seat->row . $seat->col }}@endforeach
            </td>
        </tr>
        <tr>
            <td style="padding: 10px; color: #888;">Tổng tiền</td>
            <td style="padding: 10px; text-align: right; font-weight: bold; color: #d83565;">{{ number_format($ticket->totalPrice, 0, ',', '.') }} đ</td>
        </tr>
    </table>

    <div style="text-align: center; margin: 20px 0;">
        <img style="border: 1px solid #ddd; padding: 8px; width: 160px; height: 160px;"
             alt="QR code vé"
             src="data:image/png;base64,{{ DNS2D::getBarcodePNG($ticket->code . '', 'QRCODE') }}"/>
        <p style="color: #888; font-size: 13px;">Quét mã QR này tại quầy để vào rạp</p>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{ $link_ticket }}"
           style="display: inline-block; background: #d83565; color: #fff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: bold;">
            Xem vé trực tuyến
        </a>
    </div>

    <p style="text-align: center; color: #aaa; font-size: 12px;">Đây là email tự động, vui lòng không trả lời email này.</p>
</div>
