@extends('admin.layout.index')
@section('content')
@can('movies')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <form id="infoForm" method="post" action="{{ url('admin/info') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-header pb-0">
                        <div class="d-flex align-items-center">
                            <p class="mb-0">@lang('lang.information')</p>
                            <button type="submit" form="infoForm" class="btn bg-gradient-primary btn-sm ms-auto">@lang('lang.submit')</button>
                        </div>
                        @if(count($errors) > 0)
                            <div class="alert alert-warning mt-3">
                                @foreach($errors->all() as $error)
                                    {{ $error }}<br>
                                @endforeach
                            </div>
                        @endif
                        @if(session('success'))
                            <div class="alert alert-success mt-3">{{ session('success') }}</div>
                        @endif
                        @if(session('warning'))
                            <div class="alert alert-warning mt-3">{{ session('warning') }}</div>
                        @endif
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-10">
                                <div class="form-group file-uploader">
                                    <label for="movieImage">@lang('lang.image')</label>
                                    <input id="movieImage" type="file" name="Image" class="form-control image-movie">
                                    <img style="width: 300px" 
                                    @if(isset($info['logo'])) 
                                    src="images/favicon/{{$info['logo']}}" 
                                    @else src="" 
                                    @endif class="img_movie" alt="user1">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="infoName">@lang('lang.name')</label>
                                    <input id="infoName" class="form-control" value="{{ old('name', $info['name'] ?? '') }}" name="name" type="text">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="infoPhone">@lang('lang.phone')</label>
                                    <input id="infoPhone" class="form-control" value="{{ old('phone', $info['phone'] ?? '') }}" name="phone" type="text">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="infoEmail">Email</label>
                                    <input id="infoEmail" class="form-control" value="{{ old('email', $info['email'] ?? '') }}" name="email" type="email">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="infoFacebook">Facebook</label>
                                    <input id="infoFacebook" class="form-control" value="{{ old('facebook', $info['facebook'] ?? '') }}" name="facebook" type="text">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="infoTwitter">Twitter</label>
                                    <input id="infoTwitter" class="form-control" value="{{ old('twitter', $info['twitter'] ?? '') }}" name="twitter" type="text">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="infoInstagram">Instagram</label>
                                    <input id="infoInstagram" class="form-control" value="{{ old('instagram', $info['instagram'] ?? '') }}" name="instagram" type="text">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="infoYoutube">Youtube</label>
                                    <input id="infoYoutube" class="form-control" value="{{ old('youtube', $info['youtube'] ?? '') }}" name="youtube" type="text">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="infoWorktime">@lang('lang.worktime')</label>
                                    <input id="infoWorktime" class="form-control" value="{{ old('worktime', $info['worktime'] ?? '') }}" name="worktime" type="text">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="infoCopyright">Copyright</label>
                                    <input id="infoCopyright" class="form-control" value="{{ old('copyright', $info['copyright'] ?? '') }}" name="copyright" type="text">
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
@else
<h1 align="center">Permissions Deny</h1>
@endcan
@endsection
@section('scripts')
<script>
    function readURL(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('.file-uploader .img_movie').attr('src', e.target.result).removeClass('d-none');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    $(".image-movie").change(function() {
        readURL(this);
    });
</script>
@endsection
