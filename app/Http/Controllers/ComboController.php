<?php

namespace App\Http\Controllers;

use App\Models\Combo;
use App\Models\Food;
use App\Models\Theater;
use Carbon\Carbon;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ComboController extends Controller
{
    function __construct()
    {
        $cloud_name = cloud_name();
        view()->share('cloud_name', $cloud_name);
    }

    public function combo()
    {
        $currentTheaterId = Auth::check() && !empty(Auth::user()->theater_id) ? (int) Auth::user()->theater_id : null;
        $selectedTheaterId = null;
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');

        $combos = Combo::with(['foods', 'theater'])->orderBy('id', 'DESC');
        $theaters = Theater::orderBy('id', 'ASC');

        if (!$isAdmin && $currentTheaterId) {
            $selectedTheaterId = $currentTheaterId;
            $combos->where('theater_id', $currentTheaterId);
            $theaters->where('id', $currentTheaterId);
        } elseif (request()->filled('theater_id')) {
            $selectedTheaterId = (int) request()->theater_id;
            $combos->where('theater_id', $selectedTheaterId);
        }

        $foods = Food::query();
        if ($selectedTheaterId) {
            $foods->where('theater_id', $selectedTheaterId);
        } elseif (!$isAdmin && $currentTheaterId) {
            $foods->where('theater_id', $currentTheaterId);
        } else {
            $foods->whereRaw('1=0');
        }

        return view('admin.combo.list', [
            'combos' => $combos->paginate(10)->appends(request()->query()),
            'foods' => $foods->get(),
            'theaters' => $theaters->get(),
            'currentTheaterId' => $currentTheaterId,
            'selectedTheaterId' => $selectedTheaterId,
            'showTheaterFilter' => $isAdmin,
        ]);
    }

    public function postCreate(Request $request)
    {
//        dd($request->food[0]);
        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => 'Name is required',
        ]);
        if ($request->hasFile('Image')) {
            $file = $request->file('Image');
            $img = $request['image'] = $file;
            $cloud = Cloudinary::upload($img->getRealPath(), [
                'folder' => 'combo',
                'format' => 'jpg',
            ])->getPublicId();
            $combo = new Combo(
                [
                    'theater_id' => $request->theater_id ?: (Auth::user()->theater_id ?? null),
                    'name' => $request->name,
                    'image' => $cloud,
                    'price' => $request->price,
                    'created_at' => Carbon::today(),
                ]
            );
        }else{
            return redirect('admin/combo')->with('warning','Vui lòng nhập hình ảnh');
        }
        if (empty($combo->theater_id)) {
            return redirect('admin/combo')->with('warning', 'Vui long chon rap cho combo!');
        }
        $combo->save();

        for ($i = 0; $i < count($request->food); $i++) {
            $food = Food::find($request->food[$i]);
            if (!$food || (int) $food->theater_id !== (int) $combo->theater_id) {
                $combo->delete();
                return redirect('admin/combo')->with('warning', 'Mon an trong combo phai cung rap!');
            }
            $combo->foods()->attach($food->id, ['quantity' => $request->quantity[$i]]);
        }

        return redirect('admin/combo')->with('success', 'Add Combo Successfully!');
    }

    public function postEdit(Request $request, $id)
    {
        $combo = Combo::find($id);
        if (!$combo) {
            return redirect('admin/combo')->with('warning', 'Khong tim thay combo!');
        }
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $combo->theater_id !== (int) Auth::user()->theater_id) {
            return redirect('admin/combo')->with('warning', 'Khong the thao tac combo cua rap khac!');
        }
        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => "Please enter Combo's name"
        ]);

        if ($request->hasFile('Image')) {
            $img = $request->file('Image');
            if ($combo->image != '') {
                Cloudinary::destroy($combo->image);
            }
            $cloud = Cloudinary::upload($img->getRealPath(), [
                'folder' => 'combo',
                'format' => 'jpg',
            ])->getPublicId();
            $combo->image = $cloud;
        }
        $combo->name = $request->name;
        $combo->price = $request->price;
        $combo->theater_id = $request->theater_id ?: (Auth::user()->theater_id ?? $combo->theater_id);

        $combo->foods()->detach();
        for ($i = 0; $i < count($request->food); $i++) {
            $food = Food::find($request->food[$i]);
            if (!$food || (int) $food->theater_id !== (int) $combo->theater_id) {
                return redirect('admin/combo')->with('warning', 'Mon an trong combo phai cung rap!');
            }
            $combo->foods()->attach($food->id, ['quantity' => $request->quantity[$i]]);
        }

        $combo->save();
        return redirect('admin/combo')->with('success', 'Updated Successfully!');
    }

    public function delete($id)
    {
        $combo = Combo::find($id);
        if (!$combo) {
            return response()->json(['error' => 'Khong tim thay combo!'], 404);
        }
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $combo->theater_id !== (int) Auth::user()->theater_id) {
            return response()->json(['error' => 'Khong the thao tac combo cua rap khac!'], 403);
        }

        try {
            DB::transaction(function () use ($combo) {
                // Remove pivot rows first to avoid FK conflicts on some DB setups.
                $combo->foods()->detach();
                $combo->delete();
            });

            if (!empty($combo->image)) {
                Cloudinary::destroy($combo->image);
            }

            return response()->json(['success' => 'Delete Successfully'], 200);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Khong the xoa combo nay. Vui long thu lai!'], 500);
        }
    }

    public function status(Request $request)
    {
        $combo = Combo::find($request->combo_id);
        if (!$combo) {
            return response('not found', 404);
        }
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');
        if (!$isAdmin && Auth::check() && !empty(Auth::user()->theater_id) && (int) $combo->theater_id !== (int) Auth::user()->theater_id) {
            return response('forbidden', 403);
        }
        $combo['status'] = $request->active;
        $combo->save();
        return response('success', 200);
    }
}
