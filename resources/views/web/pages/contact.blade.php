@php use Illuminate\Support\Facades\Auth; @endphp
@extends('web.layout.index')
@section('support')
    active
@endsection

@section('content')
    <section class="container-lg clearfix">
        <h2 class="py-4">Nhập thông tin hỗ trợ</h2>

            <!-- 2 column grid layout with text inputs for the first and last names -->
            <div class="row mb-4">
                <div class="col">
                    <div data-mdb-input-init class="form-outline">
                        <input type="text" id="fullname" required name="fullName"
                            value="@if (Auth::check()) {{ Auth::user()->fullName }} @endif"
                            class="form-control" />
                        <label class="form-label" for="form3Example1">@lang('lang.fullname')</label>
                    </div>
                </div>
                <div class="col">
                    <div data-mdb-input-init class="form-outline">
                        <input id="email" name="email"
                            value="@if (Auth::check()) {{ Auth::user()->email }} @endif" type="email"
                            class="form-control" />
                        <label class="form-label" for="form3Example2">Email</label>
                    </div>
                </div>
            </div>

            <!-- Email input -->
            <div data-mdb-input-init class="form-outline mb-4">
                <input id="phone" name="phone"
                    value="@if (Auth::check()) {{ Auth::user()->phone }} @endif" type="tel"
                    class="form-control" />
                <label class="form-label" >@lang('lang.phone')</label>
            </div>

            <!-- Password input -->
            <div data-mdb-input-init class="form-outline mb-4">
                <textarea id="message" required name="message" rows="3" class="form-control message_feedback"></textarea>
               
                <label class="form-label" >@lang('lang.message')</label>
            </div>



            <!-- Submit button -->
            <a class="btn btn-outline-dark btn-block mb-4 feedback w-100" href="javascript:void(0)">
               
                <span class="text ">@lang('lang.send')</span>
               
            </a>
            <!-- Register buttons -->

    </section>

    {{-- <section class="container-lg clearfix">
        <div class="form justify-content-center">
            <div class="flex">
                <label>
                    <input id="fullname" required name="fullName"
                        value="@if (Auth::check()) {{ Auth::user()->fullName }} @endif" type="text"
                        class="input">
                    <span>@lang('lang.fullname')</span>
                </label>

                <label>
                    <input id="email" name="email"
                        value="@if (Auth::check()) {{ Auth::user()->email }} @endif" type="email"
                        class="input">
                    <span>email</span>
                </label>
            </div>

            <label>
                <input id="phone" name="phone"
                    value="@if (Auth::check()) {{ Auth::user()->phone }} @endif" type="tel"
                    class="input">
                <span>@lang('lang.phone')</span>
            </label>
            <label>
                <textarea id="message" required name="message" rows="3" class="input01 message_feedback"></textarea>
                <span>@lang('lang.message')</span>
            </label>

            <a class="fancy feedback" href="javascript:void(0)">
                <span class="top-key"></span>
                <span class="text ">@lang('lang.send')</span>
                <span class="bottom-key-1"></span>
                <span class="bottom-key-2"></span>
            </a>
        </div>
    </section> --}}
@endsection
@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $('.feedback').on('click', function() {
                var message = $('.message_feedback').val();
                if (confirm("Thông tin của bạn sẽ được ghi nhận vào hệ thống, bạn có chắc muốn gửi ?") ===
                    true) {
                    $.ajax({
                        url: '/feedback',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            'fullName': $('#fullname').val(),
                            'email': $('#email').val(),
                            'phone': $('#phone').val(),
                            'message': message,
                        },
                        success: function(data) {
                            if (data['success']) {
                                alert(data.success);
                                window.location.href = "/";
                            } else if (data['error']) {
                                alert(data.error);
                            }
                        }
                    });
                }
            });
        });
    </script>
@endsection
