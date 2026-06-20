<?php

namespace App\Http\Controllers;

use App\Models\Info;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class InfoController extends Controller
{
    public function info()
    {
        $info = Info::find(1);
        return view('admin.info', [
            'info' => $info
        ]);
    }
    public function postInfo(Request $request)
    {
        Log::info('Info update request received', [
            'input' => $request->except(['_token', 'Image']),
            'has_image' => $request->hasFile('Image'),
        ]);

        $info = Info::find(1);
        if (!$info) {
            $info = new Info();
            $info->id = 1;
            $info->logo = 'cinema.png';
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'twitter' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'youtube' => ['nullable', 'string', 'max:255'],
            'worktime' => ['nullable', 'string', 'max:255'],
            'copyright' => ['nullable', 'string', 'max:255'],
            'Image' => ['nullable', 'image', 'mimes:jpg,jpeg,png'],
        ], [
            'email.email' => 'Email không hợp lệ',
            'Image.image' => 'File tải lên phải là hình ảnh',
            'Image.mimes' => 'Chỉ hỗ trợ hình ảnh jpg, jpeg, png',
        ]);

        if ($request->hasFile('Image')) {
            $file = $request->file('Image');
            $logoPath = public_path('images/favicon/' . $info->logo);

            if (!empty($info->logo) && $info->logo !== 'cinema.png' && File::exists($logoPath)) {
                File::delete($logoPath);
            }

            File::ensureDirectoryExists(public_path('images/favicon'));
            $file->move(public_path('images/favicon'), 'cinema.png');
            $data['logo'] = 'cinema.png';
        }

        unset($data['Image']);
        $info->fill($data);
        $info->save();

        Log::info('Info update saved', [
            'info' => $info->fresh()?->toArray(),
        ]);

        return redirect('admin/info')->with('success', 'Cập nhật thông tin thành công');
    }
}
