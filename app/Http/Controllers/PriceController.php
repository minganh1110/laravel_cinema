<?php

namespace App\Http\Controllers;

use App\Models\Price;
use App\Models\RoomType;
use App\Models\SeatType;
use App\Models\Theater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PriceController extends Controller
{
    private function priceMap(): array
    {
        return [
            'hssv2345t17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'hssv', 'after' => '08:00'],
            'hssv2345s17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'hssv', 'after' => '17:00'],
            'nl2345t17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'nl', 'after' => '08:00'],
            'nl2345s17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'nl', 'after' => '17:00'],
            'nctte2345t17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'nctte', 'after' => '08:00'],
            'nctte2345s17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'nctte', 'after' => '17:00'],
            'vtt2345t17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'vtt', 'after' => '08:00'],
            'vtt2345s17' => ['day' => 'Monday, Tuesday, Wednesday, Thursday', 'generation' => 'vtt', 'after' => '17:00'],
            'hssv67cnt17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'hssv', 'after' => '08:00'],
            'hssv67cns17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'hssv', 'after' => '17:00'],
            'nl67cnt17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'nl', 'after' => '08:00'],
            'nl67cns17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'nl', 'after' => '17:00'],
            'nctte67cnt17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'nctte', 'after' => '08:00'],
            'nctte67cns17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'nctte', 'after' => '17:00'],
            'vtt67cnt17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'vtt', 'after' => '08:00'],
            'vtt67cns17' => ['day' => 'Friday, Saturday, Sunday', 'generation' => 'vtt', 'after' => '17:00'],
        ];
    }

    private function theaterQuery()
    {
        $query = Theater::orderBy('id', 'ASC');
        if (Auth::check() && Auth::user()->hasRole('staff') && !empty(Auth::user()->theater_id)) {
            $query->where('id', Auth::user()->theater_id);
        }
        return $query;
    }

    public function price(Request $request)
    {
        $theaters = $this->theaterQuery()->get();
        $selectedTheaterId = (int) ($request->theater_id ?: ($theaters->first()->id ?? 0));

        $roomTypes = RoomType::where('name', '!=', '2D')->get();
        $seatType = SeatType::where('name', '!=', 'standard')->get();

        $roomTypeSurcharges = DB::table('theater_roomtype_surcharges')
            ->where('theater_id', $selectedTheaterId)
            ->pluck('surcharge', 'roomtype_id');
        foreach ($roomTypes as $rt) {
            if (isset($roomTypeSurcharges[$rt->id])) {
                $rt->surcharge = $roomTypeSurcharges[$rt->id];
            }
        }

        $seatTypeSurcharges = DB::table('theater_seattype_surcharges')
            ->where('theater_id', $selectedTheaterId)
            ->pluck('surcharge', 'seattype_id');
        foreach ($seatType as $st) {
            if (isset($seatTypeSurcharges[$st->id])) {
                $st->surcharge = $seatTypeSurcharges[$st->id];
            }
        }

        $priceValues = [];
        foreach ($this->priceMap() as $key => $condition) {
            $theaterPrice = Price::where('theater_id', $selectedTheaterId)
                ->where('day', $condition['day'])
                ->where('generation', $condition['generation'])
                ->where('after', $condition['after'])
                ->first();

            if ($theaterPrice) {
                $priceValues[$key] = $theaterPrice->price;
                continue;
            }

            $globalPrice = Price::whereNull('theater_id')
                ->where('day', $condition['day'])
                ->where('generation', $condition['generation'])
                ->where('after', $condition['after'])
                ->first();

            $priceValues[$key] = $globalPrice ? $globalPrice->price : 0;
        }

        return view('admin.prices.list', array_merge([
            'theaters' => $theaters,
            'selectedTheaterId' => $selectedTheaterId,
            'roomTypes' => $roomTypes,
            'seatTypes' => $seatType,
        ], $priceValues));
    }

    public function edit(Request $request)
    {
        $theaters = $this->theaterQuery()->get();
        $selectedTheaterId = (int) $request->theater_id;
        if (!$theaters->contains('id', $selectedTheaterId)) {
            return redirect('admin/prices')->with('warning', 'Rạp không hợp lệ!');
        }

        foreach ($this->priceMap() as $key => $condition) {
            Price::updateOrCreate(
                [
                    'theater_id' => $selectedTheaterId,
                    'day' => $condition['day'],
                    'generation' => $condition['generation'],
                    'after' => $condition['after'],
                ],
                [
                    'price' => (int) $request->$key,
                ]
            );
        }

        $roomTypes = RoomType::all();
        foreach ($roomTypes as $roomType) {
            DB::table('theater_roomtype_surcharges')->updateOrInsert(
                [
                    'theater_id' => $selectedTheaterId,
                    'roomtype_id' => $roomType->id,
                ],
                [
                    'surcharge' => (int) ($request[$roomType->name] ?? 0),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $seatTypes = SeatType::all();
        foreach ($seatTypes as $seatType) {
            DB::table('theater_seattype_surcharges')->updateOrInsert(
                [
                    'theater_id' => $selectedTheaterId,
                    'seattype_id' => $seatType->id,
                ],
                [
                    'surcharge' => (int) ($request[$seatType->name] ?? 0),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        return redirect('admin/prices?theater_id=' . $selectedTheaterId)->with('success', 'Saved!');
    }
}
