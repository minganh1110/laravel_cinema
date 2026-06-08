<?php

namespace App\Http\Controllers;

use App\Models\Food;
use App\Models\Post;
use App\Models\Theater;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FoodController extends Controller
{
    function __construct(){
        $cloud_name = cloud_name();
        view()->share('cloud_name',$cloud_name);
    }
    public function food(Request $request)
    {
        $food = Food::orderBy('id', 'DESC');
        $theaters = Theater::orderBy('id', 'ASC');
        $currentTheaterId = Auth::check() && !empty(Auth::user()->theater_id) ? (int) Auth::user()->theater_id : null;
        $selectedTheaterId = null;
        $isAdmin = Auth::check() && Auth::user()->hasRole('admin');

        if (!$isAdmin && $currentTheaterId) {
            $food->where('theater_id', $currentTheaterId);
            $theaters->where('id', $currentTheaterId);
            $selectedTheaterId = $currentTheaterId;
        } elseif ($request->filled('theater_id')) {
            $selectedTheaterId = (int) $request->theater_id;
            $food->where('theater_id', $selectedTheaterId);
        }

        return view('admin.food.list', [
            'food' => $food->paginate(10)->appends($request->query()),
            'theaters' => $theaters->get(),
            'currentTheaterId' => $currentTheaterId,
            'selectedTheaterId' => $selectedTheaterId,
            'showTheaterFilter' => $isAdmin,
        ]);
    }

    public function postCreate(Request $request)
    {
        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => 'Name is required',
        ]);
        if ($request->hasFile('Image')) {
            $file = $request->file('Image');
            $img = $request['image'] = $file;
            $cloud = Cloudinary::upload($img->getRealPath(), [
                'folder' => 'food',
                'format' => 'jpg',

            ])->getPublicId();
            $food = new Food(
                [
                    'theater_id' => $request->theater_id ?: (Auth::user()->theater_id ?? null),
                    'name' => $request->name,
                    'image' => $cloud,
                    'price' => $request->price,
                ]
            );
        }else{
            return redirect('admin/food')->with('warning','Vui lòng nhập hình ảnh');
        }
        $food->save();
        return redirect('admin/food')->with('success', 'Add Food Successfully!');
    }

    public function postEdit(Request $request, $id)
    {
        $food = Food::find($id);
        if (!$food) {
            return redirect('admin/food')->with('warning', 'Khong tim thay mon an!');
        }
        if (Auth::check() && !empty(Auth::user()->theater_id) && (int) $food->theater_id !== (int) Auth::user()->theater_id) {
            return redirect('admin/food')->with('warning', 'Khong the thao tac mon an cua rap khac!');
        }

        $request->validate([
            'name' => 'required'
        ], [
            'name.required' => "Please enter Food's name"
        ]);

        if ($request->hasFile('Image')) {
            $file = $request->file('Image');
            $img = $request['image'] = $file;
            if ($food['image'] != '') {
                Cloudinary::destroy($food['image']);
            }
            $cloud = Cloudinary::upload($img->getRealPath(), [
                'folder' => 'food',
                'format' => 'jpg',
            ])->getPublicId();
            $request['image'] = $cloud;
        }
        $request['theater_id'] = $request->theater_id ?: (Auth::user()->theater_id ?? $food->theater_id);
        $food->update($request->all());
        return redirect('admin/food')->with('success', 'Updated Successfully!');
    }

    public function delete($id)
    {
        $food = Food::find($id);
        if (!$food) {
            return response()->json(['error' => 'Khong tim thay mon an!'], 404);
        }
        if (Auth::check() && !empty(Auth::user()->theater_id) && (int) $food->theater_id !== (int) Auth::user()->theater_id) {
            return response()->json(['error' => 'Khong the thao tac mon an cua rap khac!'], 403);
        }

        try {
            DB::transaction(function () use ($food) {
                // Remove combo relations first to avoid FK violations.
                $food->combos()->detach();
                $food->delete();
            });

            if (!empty($food['image'])) {
                Cloudinary::destroy($food['image']);
            }

            return response()->json(['success' => 'Delete Successfully']);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Khong the xoa mon an nay. Vui long thu lai!'], 500);
        }
    }
    public function status(Request $request){
        $food = Food::find($request->food_id);
        if (!$food) {
            return response('not found', 404);
        }
        if (Auth::check() && !empty(Auth::user()->theater_id) && (int) $food->theater_id !== (int) Auth::user()->theater_id) {
            return response('forbidden', 403);
        }
        $food['status'] = $request->active;
        $food->save();
        return response('success',200);
    }
}
