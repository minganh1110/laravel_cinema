<?php

namespace App\Services;

use App\Models\Ticket;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TicketPdfGenerator
{
    public function generate(Ticket $ticket): string
    {
        $ticket->loadMissing([
            'schedule.movie',
            'schedule.room.theater',
            'ticketSeats',
            'ticketCombos',
            'ticketFoods',
        ]);

        $directory = storage_path('app/public/tickets');
        File::ensureDirectoryExists($directory);

        $path = $directory . DIRECTORY_SEPARATOR . 'ticket_' . $ticket->code . '.pdf';
        File::put($path, $this->buildPdf($ticket));

        return $path;
    }

    private function buildPdf(Ticket $ticket): string
    {
        $content = $this->buildContent($ticket);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
            "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function buildContent(Ticket $ticket): string
    {
        $movie = $ticket->schedule->movie->name ?? '';
        $theater = $ticket->schedule->room->theater->name ?? '';
        $room = $ticket->schedule->room->name ?? '';
        $date = $ticket->schedule ? date('d/m/Y', strtotime($ticket->schedule->date)) : '';
        $time = $ticket->schedule
            ? date('H:i', strtotime($ticket->schedule->startTime)) . ' - ' . date('H:i', strtotime($ticket->schedule->endTime))
            : '';
        $seats = $ticket->ticketSeats
            ->map(fn ($seat) => $seat->row . $seat->col)
            ->implode(', ');

        $lines = [
            ['Ticket code', '#' . $ticket->code],
            ['Movie', $movie],
            ['Theater', $theater],
            ['Room', $room],
            ['Date', $date],
            ['Time', $time],
            ['Seats', $seats],
            ['Total', number_format((int) $ticket->totalPrice, 0, ',', '.') . ' VND'],
        ];

        $content = "1 1 1 rg 0 0 595 842 re f\n";
        $content .= "0.85 0.85 0.85 rg 50 80 495 700 re f\n";
        $content .= "1 1 1 rg 55 85 485 690 re f\n";
        $content .= $this->text('THE SUN CINEMA', 70, 735, 22, true);
        $content .= $this->text('COUNTER TICKET', 70, 705, 13, false);
        $content .= "0.84 0.15 0.32 rg 70 685 455 2 re f\n";

        $y = 640;
        foreach ($lines as [$label, $value]) {
            $content .= $this->text($label . ':', 70, $y, 11, true);
            $content .= $this->text($value, 185, $y, 11, false);
            $y -= 28;
        }

        $content .= $this->text('Scan this QR code at the gate', 70, 210, 11, false);
        $content .= $this->drawQrCode((string) $ticket->code, 360, 185, 120);
        $content .= $this->text('Generated: ' . now()->format('d/m/Y H:i'), 70, 120, 9, false);

        return $content;
    }

    private function text(string $value, int $x, int $y, int $size, bool $bold): string
    {
        $font = $bold ? 'F2' : 'F1';
        return "0 0 0 rg BT /{$font} {$size} Tf {$x} {$y} Td (" . $this->escapeText($value) . ") Tj ET\n";
    }

    private function escapeText(string $value): string
    {
        $value = Str::ascii($value);
        $value = preg_replace('/[^\x20-\x7E]/', '', $value) ?: '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }

    private function drawQrCode(string $value, int $x, int $y, int $size): string
    {
        $qrCode = Encoder::encode($value, ErrorCorrectionLevel::L());
        $matrix = $qrCode->getMatrix();
        $width = $matrix->getWidth();
        $module = $size / $width;
        $content = "1 1 1 rg {$x} {$y} {$size} {$size} re f\n";
        $content .= "0 0 0 rg\n";

        for ($row = 0; $row < $width; $row++) {
            for ($col = 0; $col < $width; $col++) {
                if ($matrix->get($col, $row) !== 1) {
                    continue;
                }
                $rx = $x + ($col * $module);
                $ry = $y + (($width - $row - 1) * $module);
                $content .= $this->number($rx) . ' ' . $this->number($ry) . ' ' . $this->number($module) . ' ' . $this->number($module) . " re f\n";
            }
        }

        return $content;
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    }
}
