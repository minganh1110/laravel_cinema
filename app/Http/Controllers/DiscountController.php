<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\Theater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DiscountController extends Controller
{
    public function discount(Request $request)
    {
        Discount::deactivateExpired();

        $currentTheaterId = Auth::check() && !empty(Auth::user()->theater_id) ? (int) Auth::user()->theater_id : null;
        $selectedTheaterId = null;
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');

        $discount = Discount::with('theater')->orderBy('id', 'DESC');
        $theaters = Theater::orderBy('id', 'ASC');

        if (!$isAdmin && $currentTheaterId) {
            $selectedTheaterId = $currentTheaterId;
            $discount->where('theater_id', $currentTheaterId);
            $theaters->where('id', $currentTheaterId);
        } elseif ($request->filled('theater_id')) {
            $selectedTheaterId = (int) $request->theater_id;
            $discount->where(function ($query) use ($selectedTheaterId) {
                $query->where('theater_id', $selectedTheaterId)
                    ->orWhereNull('theater_id');
            });
        }

        return view('admin.discount.list', [
            'discount' => $discount->paginate(25)->appends($request->query()),
            'theaters' => $theaters->get(),
            'currentTheaterId' => $currentTheaterId,
            'selectedTheaterId' => $selectedTheaterId,
            'showTheaterFilter' => $isAdmin,
        ]);
    }

    public function postCreate(Request $request)
    {
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        $theaterId = $request->theater_id ?: (!$isAdmin ? (Auth::user()->theater_id ?? null) : null);

        $request->validate([
            'name'=>'required',
            'theater_id' => ['nullable', 'exists:theaters,id'],
            'code' => [
                'required',
                Rule::unique('discounts')->where(function ($query) use ($theaterId) {
                    return $theaterId
                        ? $query->where('theater_id', $theaterId)
                        : $query->whereNull('theater_id');
                }),
            ],
            'percent'=>'numeric|min:0|max:100',
            'quantity'=>'required|integer|min:0',
            'expires_at' => ['required', 'date'],
        ], [
            'name.required'=>'Please enter name',
            'theater_id.exists' => 'Theater is invalid',
            'code.required' => "Please enter code",
            'code.unique' => 'Code exists in this theater',
            'percent.max'=>"Maximum discount code is 100",
            'percent.min'=>"Minimum discount code is 0",
            'quantity.required' => 'Please enter quantity',
            'quantity.min' => 'Minimum quantity is 0',
            'expires_at.required' => 'Please enter expiration time',
            'expires_at.date' => 'Expiration time is invalid',
        ]);

        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $theaterId !== (int) Auth::user()->theater_id) {
            return redirect('admin/discount')->with('warning', 'Khong the thao tac ma giam gia cua rap khac!');
        }

        Discount::create([
            'theater_id' => $theaterId,
            'name' => $request->name,
            'code' => $request->code,
            'percent' => $request->percent,
            'quantity' => $request->quantity,
            'expires_at' => $request->expires_at,
            'status' => strtotime($request->expires_at) > time(),
        ]);

        return redirect('admin/discount')->with('success', 'Added Successfully!');
    }

    public function postEdit(Request $request,$id)
    {
        $discount = Discount::find($id);
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$discount) {
            return redirect('admin/discount')->with('warning', 'Khong tim thay ma giam gia!');
        }

        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $discount->theater_id !== (int) Auth::user()->theater_id) {
            return redirect('admin/discount')->with('warning', 'Khong the thao tac ma giam gia cua rap khac!');
        }

        $theaterId = $request->theater_id ?: (!$isAdmin ? (Auth::user()->theater_id ?? $discount->theater_id) : null);

        $request->validate([
            'theater_id' => ['nullable', 'exists:theaters,id'],
            'code' => [
                'required',
                Rule::unique('discounts')->where(function ($query) use ($theaterId) {
                    return $theaterId
                        ? $query->where('theater_id', $theaterId)
                        : $query->whereNull('theater_id');
                })->ignore($discount->id),
            ],
            'percent'=>'numeric|min:0|max:100',
            'quantity'=>'required|integer|min:0',
            'expires_at' => ['required', 'date'],
        ], [
            'theater_id.exists' => 'Theater is invalid',
            'code.required' => "Please enter code",
            'code.unique' => 'Code exists in this theater',
            'percent.max'=>"Maximum discount code is 100",
            'percent.min'=>"Minimum discount code is 0",
            'quantity.required' => 'Please enter quantity',
            'quantity.min' => 'Minimum quantity is 0',
            'expires_at.required' => 'Please enter expiration time',
            'expires_at.date' => 'Expiration time is invalid',
        ]);

        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $theaterId !== (int) Auth::user()->theater_id) {
            return redirect('admin/discount')->with('warning', 'Khong the thao tac ma giam gia cua rap khac!');
        }

        $discount->update([
            'theater_id' => $theaterId,
            'name' => $request->name,
            'code' => $request->code,
            'percent' => $request->percent,
            'quantity' => $request->quantity,
            'expires_at' => $request->expires_at,
            'status' => strtotime($request->expires_at) > time() ? $discount->status : 0,
        ]);

        return redirect('admin/discount')->with('success', 'Update Successfully!');
    }
    public function delete($id)
    {
        $discount = Discount::find($id);
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$discount) {
            return response()->json(['error' => 'Khong tim thay ma giam gia!'], 404);
        }
        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $discount->theater_id !== (int) Auth::user()->theater_id) {
            return response()->json(['error' => 'Khong the thao tac ma giam gia cua rap khac!'], 403);
        }
        if($discount['status'] ==0){
            Discount::destroy($id);
            return response()->json(['success' => 'Delete Successfully']);
        }
        else{
            return response()->json(['error' => "Please change status to offline" ]);
        }
    }
    public function status(Request $request){
        $discount = Discount::find($request->discount_id);
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$discount) {
            return response()->json(['error' => 'Khong tim thay ma giam gia!'], 404);
        }
        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $discount->theater_id !== (int) Auth::user()->theater_id) {
            return response()->json(['error' => 'Khong the thao tac ma giam gia cua rap khac!'], 403);
        }
        if ((int) $request->active === 1 && $discount->isExpired()) {
            $discount->status = 0;
            $discount->save();
            return response()->json(['error' => 'Ma khuyen mai da het han!'], 422);
        }
        $discount['status'] = $request->active;
        $discount->save();
        return response()->json(['success' => true], 200);
    }

}
