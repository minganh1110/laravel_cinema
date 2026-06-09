@php use Illuminate\Support\Facades\Auth; @endphp
@extends('web.layout.index')
@section('css')
    .vnpay-red {
    color: #e50019;
    font-weight: 700;
    }
    .vnpay-blue {
    color: #004a9c;
    font-weight: 700;
    }
    .vnpay-logo>sup {
    line-height: 1;
    font-size: 60%;
    top: -1em;
    }
    .vnpay-red {
    color: #e50019;
    font-weight: 700;
    }
@endsection
@section('content')
    <section class="container-fluid clearfix row">
        {{--  Breadcrumb  --}}
        <nav aria-label="breadcrumb mt-5">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="#" class="link link-dark">@lang('lang.home')</a></li>
                <li class="breadcrumb-item"><a href="#" class="link link-dark">@lang('lang.movie_is_playing')</a></li>
                <li class="breadcrumb-item"><a href="/movie/{{ $movie->id }}"
                        class="link link-dark">{{ $movie->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">
                    <a href="#" class="link link-secondary disabled text-decoration-none">@lang('lang.ticket')</a>
                </li>
            </ol>
        </nav>

        <div class="row">
            {{-- Thông tin vé --}}
            <div class="col-12 col-lg-3">
                <h4>@lang('lang.ticket_information')</h4>
                <div id="ticket_info" class="card mb-3 bg-dark text-light px-0 sticky-top">
                    <div class="row">
                        <div class="col-12 col-md-3 col-lg-12 d-flex justify-content-center">
                            @if (strstr($movie->image, 'https') == '')
                                <img class="img p-3 w-100" alt="..." style="max-height: 361px; max-width: 241px"
                                    src="https://res.cloudinary.com/{{ $cloud_name }}/image/upload/{{ $movie->image }}.jpg">
                            @else
                                <img class="img p-3 w-100" alt="..." style="max-height: 361px; max-width: 241px"
                                    src="{{ $movie->image }}">
                            @endif
                        </div>
                        <div class="col-12 col-md-9 col-lg-12">
                            <div class="card-body">
                                <h5 class="card-title">{{ $movie->name }}</h5>
                                <ul class="list-group">
                                    <li class="list-group-item bg-transparent text-light border-0">
                                        @lang('lang.showtime_web'):
                                        <strong class="ps-2">
                                            {{ date('d/m/Y', strtotime($schedule->date)) . ' ' . date('H:i', strtotime($schedule->startTime)) }}
                                        </strong>
                                    </li>
                                    <li class="list-group-item bg-transparent text-light border-0">
                                        @lang('lang.theater'): <strong class="ps-2">{{ $room->theater->name }}</strong>
                                    </li>
                                    <li class="list-group-item bg-transparent text-light border-0">
                                        @lang('lang.room'): <strong class="ps-2">{{ $room->name }}</strong>
                                    </li>
                                    <li class="list-group-item bg-transparent text-light border-0">
                                        @lang('lang.rated'): <strong class="ps-2">
                                            <span
                                                class="badge @if ($movie->rating->name == 'C18') bg-danger
                                                            @elseif($movie->rating->name == 'C16') bg-warning
                                                            @elseif($movie->rating->name == 'P') bg-success
                                                            @elseif($movie->rating->name == 'P') bg-primary
                                                            @else bg-info @endif me-1">
                                                {{ $movie->rating->name }}
                                            </span> - {{ $movie->rating->description }}
                                        </strong>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer" style="background: #2e292e;">
                        <div class="d-flex flex-column">
                            <div class="d-flex text-light p-2">
                                <span class="flex-shrink-0"><i class="fa-solid fa-popcorn"></i>&numsp;Combo:</span>
                                <div id="ticket_combos" class="flex-grow-1 text-end d-flex flex-column"></div>
                            </div>
                            <div class="d-flex text-light p-2">
                                <span class="flex-shrink-0">
                                    <i class="fa-solid fa-seat-airline text-uppercase"></i>&numsp;@lang('lang.seat'):
                                </span>
                                <div id="ticket_seats" class="flex-grow-1 justify-content-end d-flex"></div>
                            </div>
                            <div class="d-flex text-light p-2">
                                <span class="flex-shrink-0"><i
                                        class="fa-solid fa-equals"></i>&numsp;@lang('lang.total_price'):</span>
                                <div class="flex-grow-1 text-end .ticketTotal"><span id="ticketSeat_totalPrice"></span> đ
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- Chọn Ghế/Combo/Thanh toán --}}
            <div class="col-12 col-lg-9">
                {{-- Process bar --}}
                <ul class="nav justify-content-around fw-bold">
                    <li class="nav-item">
                        <a class="nav-link active text-warning" href="#Seats" aria-controls="seat" aria-expanded="true"
                            data-bs-toggle="collapse" data-bs-target="#Seats">1. @lang('lang.choose_seat')</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link disabled text-secondary" href="#Combos">2. @lang('lang.choose_combo')</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link disabled text-secondary" href="#Payment">3. @lang('lang.payment')</a>
                    </li>
                </ul>
                <div class="progress" role="progressbar" aria-label="Example 1px high" aria-valuenow="10" aria-valuemin="0"
                    aria-valuemax="30" style="height: 2px">
                    {{-- <div class="progress-bar " style="width: 34%"></div> --}}
                </div>
                {{-- Process bar : end --}}

                <div id="mainTicket">
                    {{-- Ghế ngồi --}}
                    <div id="Seats" class="collapse show" data-bs-parent="#mainTicket">
                        <h4 class="mt-5">@lang('lang.choose_seat')</h4>
                        <div class="container-fluid py-4">
                            <div class="row">
                                <div class="col-12">
                                    <div class="card mb-4">
                                        <div class="card-header pb-0">
                                            <h6>{{ $room->name }}</h6>
                                        </div>
                                        <div class="card-body px-0 pt-0 pb-2">
                                            {{-- Giá vé --}}
                                            <div class="d-flex container my-3 justify-content-center">
                                                <ul class="list-group list-group-horizontal">
                                                    <li class="list-group-item border-0">
                                                        <strong>@lang('lang.ticket_price'):</strong>
                                                    </li>
                                                    @foreach ($seatTypes as $seatType)
                                                        <li class="list-group-item border-0">
                                                            <div class="d-flex">
                                                                <div class="d-inline-block me-2"
                                                                    style="width: 24px; height: 24px; background-color: {{ $seatType->color }}">
                                                                </div>
                                                                {{ number_format($seatType->surcharge + $price + $roomSurcharge, 0, ',', '.') }}
                                                                đ
                                                            </div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                <div class="vr"></div>
                                                <ul class="list-group list-group-horizontal">
                                                    <li class="list-group-item border-0">
                                                        <div class="d-flex">
                                                            <div class="d-inline-block me-2 text-center"
                                                                style="width: 24px; height: 24px; background-color: #dc3545">
                                                                <i class="fa-solid text-light fa-check"></i>
                                                            </div>
                                                            Ghế đang chọn
                                                        </div>
                                                    </li>
                                                    <li class="list-group-item border-0">
                                                        <div class="d-flex">
                                                            <div class="d-inline-block me-2"
                                                                style="width: 24px; height: 24px; background-color: #c3c3c3">
                                                            </div>
                                                            Ghế đã bán
                                                        </div>
                                                    </li>
                                                    <li class="list-group-item border-0">
                                                        <div class="d-flex">
                                                            <div class="d-inline-block me-2 text-center text-dark"
                                                                style="width: 24px; height: 24px; background-color: #cccccc">
                                                                X
                                                            </div>
                                                            Ghế bảo trì
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>

                                            <div class="d-block overflow-x-auto text-center">
                                                <div
                                                    class="d-inline-block flex-nowrap mt-2 my-auto mb-4 text-center justify-content-center">
                                                    {{-- Màn hình --}}
                                                    @lang('lang.screen')
                                                    <div class="row bg-dark mx-auto"
                                                        style="height: 2px; max-width: 540px"></div>
                                                    <div class="row d-block m-2" style="margin: 2px">
                                                        <div class="d-flex flex-nowrap align-middle my-0 mx-1 py-1 px-0 disabled"
                                                            style="width: 30px; height: 30px; line-height: 22px; font-size: 10px">
                                                        </div>
                                                    </div>

                                                    {{-- Ghế --}}
                                                    @foreach ($room->rows as $row)
                                                        <div class="row d-flex flex-nowrap justify-content-center"
                                                            id="Row_{{ $row->row }}"
                                                            style="@if ($room->seats->count() > 300) width: 1500px; @endif margin: 2px">
                                                            @foreach ($room->seats as $seat)
                                                                @if ($loop->first)
                                                                    <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                        style="width: 30px; height: 30px; margin: 2px 0;"
                                                                        choice="empty"></div>
                                                                    <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                        style="width: 30px; height: 30px; margin: 2px 0;"
                                                                        choice="empty"></div>
                                                                @endif
                                                                @if ($seat->row == $row->row)
                                                                    @for ($m = 0; $m < $seat->ms; $m++)
                                                                        <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                            style="width: 30px; height: 30px; margin: 2px 0;"
                                                                            choice="empty"></div>
                                                                    @endfor
                                                                    @if ($seat->status == 1)
                                                                        <div class="seat d-inline-block mx-1 align-middle py-1 px-0 seat_enable"
                                                                            id="Seat_{{ $seat->row . $seat->col }}"
                                                                            choice="0"
                                                                            data-seat-type="{{ mb_strtolower($seat->seatType->name) }}"
                                                                            data-seat-price="{{ $seat->seatType->surcharge + $roomSurcharge + $price }}"
                                                                            style="background-color: {{ $seat->seatType->color }}; cursor: pointer; width: 30px; height: 30px; line-height: 22px; font-size: 10px; margin: 2px 0;"
                                                                            onclick="seatChoice('{{ $seat->row }}', {{ $seat->col }},{{ $seat->seatType->surcharge + $roomSurcharge + $price }})">
                                                                            {{ $seat->row . $seat->col }}
                                                                        </div>
                                                                    @else
                                                                        <div class="seat d-inline-block align-middle py-1 px-0 text-dark disabled"
                                                                            style="background-color: #cccccc; width: 30px; height: 30px;
                                                                             line-height: 22px; font-size: 10px; margin: 2px 0;"
                                                                            choice="1">
                                                                            X
                                                                        </div>
                                                                    @endif
                                                                    @for ($n = 0; $n < $seat->me; $n++)
                                                                        <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                            style="width: 30px; height: 30px; margin: 2px 0;"
                                                                            choice="empty"></div>
                                                                    @endfor
                                                                @endif
                                                                @if ($loop->last)
                                                                    <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                        style="width: 30px; height: 30px; margin: 2px 0;"
                                                                        choice="empty"></div>
                                                                    <div class="seat d-inline-block align-middle disabled seat_empty"
                                                                        style="width: 30px; height: 30px; margin: 2px 0;"
                                                                        choice="empty"></div>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                        @for ($m = 0; $m < $row->mb; $m++)
                                                            <div class="row d-flex flex-nowrap" style="margin: 2px">
                                                                <div class="d-inline-block align-middle disabled seat_empty"
                                                                    style="width: 30px; height: 30px; margin: 2px 0;">
                                                                </div>
                                                            </div>
                                                        @endfor
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-footer">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-start w-50 ms-2 mt-4 float-end">
                            <button class="btn btn-warning text-decoration-underline text-center btn_next">
                                @lang('lang.next') <i class="fa-solid fa-angle-right"></i>
                            </button>
                            <button id="seatChoiceNext" aria-expanded="false" data-bs-toggle="collapse"
                                data-bs-target="#Combos" class="d-none"></button>
                        </div>
                    </div>

                    {{-- Combo --}}
                    <div id="Combos" class="mt-5 collapse" data-bs-parent="#mainTicket">
                        <h4>@lang('lang.choose_combo')</h4>
                        <div class="row g-2 mt-2 row-cols-2" data-bs-parent="#mainContent">
                            @foreach ($combos as $combo)
                                <!-- Combo -->
                                <div class="col">
                                    <div class="card px-0 overflow-hidden" id="Combo_{{ $combo->id }}"
                                        style="background: #f5f5f5">
                                        <div class="row g-0">
                                            <div class="col-lg-4 col-12">
                                                @if (strstr($combo->image, 'https') == '')
                                                    <img class="img-fluid w-100" alt="..."
                                                        style="max-height: 361px; max-width: 241px"
                                                        src="https://res.cloudinary.com/{{ $cloud_name }}/image/upload/{{ $combo->image }}.jpg">
                                                @else
                                                    <img class="img-fluid w-100" alt="..."
                                                        style="max-height: 361px; max-width: 241px"
                                                        src="{{ $combo->image }}">
                                                @endif
                                            </div>
                                            <div class="col-lg-8 col-12">
                                                <div class="card-body">
                                                    <h5 class="card-title text-dark">{{ $combo->name }}</h5>
                                                    <p class="card-text text-dark">
                                                        @foreach ($combo->foods as $food)
                                                            @if ($loop->first)
                                                                {{ $food->pivot->quantity . ' ' . $food->name }}
                                                            @else
                                                                + {{ $food->pivot->quantity . ' ' . $food->name }}
                                                            @endif
                                                        @endforeach
                                                    </p>
                                                    <p class="card-text">Giá: <span
                                                            class="fw-bold">{{ number_format($combo->price) }} đ</span>
                                                    </p>
                                                </div>
                                                <div class="card-body input_combo_block">
                                                    <div class="input-group">
                                                        <button class="btn minus_combo disabled"
                                                            onclick="minusCombo({{ $combo->id }}, {{ $combo->price }}, '{{ $combo->name }}')">
                                                            <i class="fa-solid fa-circle-minus"></i>
                                                        </button>
                                                        <input type="number" class="form-control input_combo"
                                                            name="combo[{{ $combo->id }}]" value="0" readonly
                                                            min="0" max="4" style="max-width: 80px"
                                                            aria-label="">
                                                        <button class="btn plus_combo"
                                                            onclick="plusCombo({{ $combo->id }}, {{ $combo->price }}, '{{ $combo->name }}')">
                                                            <i class="fa-solid fa-circle-plus"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <!-- Combo: end -->
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-center mt-4">
                            <button id="comboBack"
                                class="btn btn-warning mx-2 text-decoration-underline text-center btn_back"
                                onclick="comboBack()" aria-expanded="false" data-bs-toggle="collapse"
                                data-bs-target="#Seats"><i class="fa-solid fa-angle-left"></i> @lang('lang.previous')
                            </button>

                            <button class="btn btn-warning mx-2  text-decoration-underline text-center btn_next"
                                onclick="comboNext()" aria-controls="Payment" aria-expanded="false"
                                data-bs-toggle="collapse" data-bs-target="#Payment">@lang('lang.next') <i
                                    class="fa-solid fa-angle-right"></i></button>
                        </div>
                    </div>

                    {{-- Thanh toán --}}
                    <div id="Payment" class="mt-5 collapse" data-bs-parent="#mainTicket">
                        <form id="paymentForm" action="/payment/create" method="post">
                            @csrf
                            <h4 class="mt-4">@lang('lang.discount')</h4>
                            <div class="bg-dark-subtle p-5">
                                <div class="row row-cols-1">
                                    <div class="form-check pe-4" id="bankCode">
                                        <div class="input-group">
                                            <input type="text" class="form-control border-dark" id="discount"
                                                aria-label="" placeholder="nhập mã khuyến mãi...">
                                            <a id="btn_apply_discount" class="btn btn-danger">@lang('lang.apply')</a>
                                        </div>
                                    </div>
                                    <table class="table table-bordered mt-2">
                                        <tbody>
                                            <tr id="disList">
                                                <td id="disCode"></td>
                                                <td id="disPercent"></td>
                                                <td id="disStatus"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <h4 class="mt-4">@lang('lang.payment')</h4>

                            <div class="bg-dark-subtle p-5">
                                <div class="row mb-4">
                                    <div class="col-12 col-md-6">
                                        <label for="point" class="form-label fw-semibold">Dùng điểm thưởng</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Điểm hiện có: {{ number_format(Auth::user()->point, 0, ',', '.') }}</span>
                                            <input type="number" min="0" step="1000" id="point" class="form-control"
                                                placeholder="Nhập điểm muốn dùng">
                                        </div>
                                        <small class="text-muted">Tối đa 90% tổng hóa đơn và không vượt quá điểm hiện có.</small>
                                    </div>
                                </div>
                                <div class="row row-cols-1">
                                    <div class="col container">
                                        <div class="form-check pe-4" id="bankCode">
                                            <input id="bankCode1" class="btn-check" type="radio" name="bankCode"
                                                value="" aria-label="">
                                            <label for="bankCode1"
                                                class="fw-semibold btn btn-light btn-outline-primary h3 p-3 my-2 w-100 text-start text-dark">
                                                Thanh toán bằng ứng dụng hỗ trợ
                                                <span class="vnpay-logo">
                                                    <span class="vnpay-red">VN</span><span
                                                        class="vnpay-blue">PAY</span><sup class="vnpay-red">QR</sup>
                                                </span>
                                                <img src="/paymentv2/images/icons/mics/64x64-vnpay-qr.svg" alt="">
                                            </label>

                                            <input id="bankCode2" class="btn-check" type="radio" name="bankCode"
                                                value="VNBANK" aria-label="">
                                            <label for="bankCode2"
                                                class="fw-semibold btn btn-light btn-outline-primary h3 p-3 my-2 w-100 text-start text-dark">
                                                Thanh toán qua thẻ ATM/Tài khoản nội địa
                                            </label>
                                            <div class="small text-muted mb-3">
                                                <div>Thong tin test sandbox VNPAY:</div>
                                                <div>Ngan hang: NCB</div>
                                                <div>So the: 9704198526191432198</div>
                                                <div>Ten chu the: NGUYEN VAN A</div>
                                                <div>Ngay phat hanh: 07/15</div>
                                                <div>OTP: 123456</div>
                                            </div>

                                            <input id="bankCode3" class="btn-check" type="radio" name="bankCode"
                                                value="INTCARD" aria-label="">
                                            <label for="bankCode3"
                                                class="fw-semibold btn btn-light btn-outline-primary h3 p-3 my-2 w-100 text-start text-dark">
                                                Thanh toán qua thẻ quốc tế
                                            </label>
                                        </div>
                                        <input type="hidden" id="amount" name="amount" value="20000">
                                        <input type="hidden" id="language" name="language" value="@lang('lang.language')">
                                        <input type="hidden" id="timePayment" name="time" value="">
                                        <input type="hidden" id="ticket_id" name="ticket_id" value="">
                                        <input type="hidden" id="hasDiscount" name="hasDiscount" value="false">
                                        <input type="hidden" id="pointHidden" name="point" value="0">
                                    </div>
                                </div>
                            </div>


                            <div class="d-flex justify-content-center mt-4">
                                <button type="button" class="btn btn-warning mx-2 text-decoration-underline text-center"
                                    onclick="paymentBack()" aria-expanded="true" data-bs-toggle="collapse"
                                    data-bs-target="#Combos">
                                    <i class="fa-solid fa-angle-left"></i> @lang('lang.previous')
                                </button>
                                <button type="button" onclick="paymentNext()"
                                    class="btn btn-warning mx-2 text-decoration-underline text-uppercase text-center">
                                    Đặt vé <i class="fa-solid fa-angle-right"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('js')
    <script>
        $(document).ready(() => {
            $i = 0;
            let $iCombo = [];
            let $arrSeatHtml = [];
            let $ticket_seats = {};
            let $ticket_combos = {};
            let $ticket_id = -1;
            let $countdown = {
                interval: null
            };
            let $sum = 0;
            let $holdState = false;
            const userPoint = {{ (int) Auth::user()->point }};
            let discountPercent = 0;
            let pointUsed = 0;

            recalcPaymentTotal = () => {
                let total = $sum;
                if (discountPercent > 0) {
                    total = (total * (100 - discountPercent)) / 100;
                }

                const maxPointByTotal = Math.floor((total * 90 / 100) / 1000) * 1000;
                const maxUsablePoint = Math.max(0, Math.min(userPoint, maxPointByTotal));
                if (pointUsed > maxUsablePoint) {
                    pointUsed = maxUsablePoint;
                    $('#point').val(pointUsed);
                }

                total -= pointUsed;
                if (total < 0) total = 0;

                $('#ticketSeat_totalPrice').text(Math.round(total).toLocaleString('vi-VN'));
                $('#amount').val(Math.round(total));
                $('#pointHidden').val(pointUsed);
                $('#point').attr('max', maxUsablePoint);
            }

            startTimer = (duration, display, countdown) => {
                var timer = duration,
                    minutes, seconds;
                countdown.interval = setInterval(function() {
                    minutes = parseInt(timer / 60, 10);
                    seconds = parseInt(timer % 60, 10);

                    minutes = minutes < 10 ? "0" + minutes : minutes;
                    seconds = seconds < 10 ? "0" + seconds : seconds;

                    display.textContent = minutes + ":" + seconds;
                    $('#timePayment').val(minutes);
                    timer--;
                    if (timer === -2) {
                        alert('đã quá thời hạn thanh toán');
                        $.ajaxSetup({
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        });
                        $.ajax({
                            url: "/tickets/delete",
                            type: 'DELETE',
                            dataType: 'json',
                            data: {
                                'ticket_id': $ticket_id,
                            },
                        });
                        window.location.replace('/');
                    }
                }, 1000);
            }
            isCoupleSeatType = (seatType) => {
                const val = (seatType || '').toString().toLowerCase();
                return val.includes('couple') || val.includes('doi') || val.includes('cap');
            }

            findPairSeat = (row, col, seatType) => {
                const rightSeat = $('#Seats').find('#Seat_' + row + (col + 1));
                if (rightSeat.length && parseInt(rightSeat.attr('choice')) === 0 &&
                    (rightSeat.attr('data-seat-type') || '').toLowerCase() === seatType) {
                    return { col: col + 1, price: parseInt(rightSeat.attr('data-seat-price')) || 0 };
                }

                const leftSeat = $('#Seats').find('#Seat_' + row + (col - 1));
                if (leftSeat.length && parseInt(leftSeat.attr('choice')) === 0 &&
                    (leftSeat.attr('data-seat-type') || '').toLowerCase() === seatType) {
                    return { col: col - 1, price: parseInt(leftSeat.attr('data-seat-price')) || 0 };
                }
                return null;
            }

            findSelectedPairSeat = (row, col, seatType) => {
                const rightSeat = $('#Seats').find('#Seat_' + row + (col + 1));
                if (rightSeat.length && parseInt(rightSeat.attr('choice')) === 1 &&
                    (rightSeat.attr('data-seat-type') || '').toLowerCase() === seatType) {
                    return { col: col + 1, price: parseInt(rightSeat.attr('data-seat-price')) || 0 };
                }

                const leftSeat = $('#Seats').find('#Seat_' + row + (col - 1));
                if (leftSeat.length && parseInt(leftSeat.attr('choice')) === 1 &&
                    (leftSeat.attr('data-seat-type') || '').toLowerCase() === seatType) {
                    return { col: col - 1, price: parseInt(leftSeat.attr('data-seat-price')) || 0 };
                }
                return null;
            }

            seatChoice = (row, col, price, internalSelect = false) => {
                var $seatCurrent = $('#Seats').find('#Seat_' + row + col);
                var choice = parseInt($seatCurrent.attr('choice'));
                const seatType = ($seatCurrent.attr('data-seat-type') || '').toLowerCase();
                const isCouple = isCoupleSeatType(seatType);

                if (choice === 1) {
                    $i--;
                    $seatCurrent.replaceWith($arrSeatHtml[row + col]);
                    $(`#ticketSeat_${row + col}`).remove();
                    $sum -= price;
                    recalcPaymentTotal();
                    delete $ticket_seats[row + col];

                    if (isCouple && !internalSelect) {
                        const selectedPair = findSelectedPairSeat(row, col, seatType);
                        if (selectedPair) {
                            seatChoice(row, selectedPair.col, selectedPair.price, true);
                        }
                    }
                } else {
                    let pairSeat = null;
                    if (isCouple && !internalSelect) {
                        pairSeat = findPairSeat(row, col, seatType);
                        if (!pairSeat) {
                            alert('Ghe cap doi phai chon theo cap lien ke.');
                            return;
                        }
                    }

                    const seatsNeed = (isCouple && !internalSelect) ? 2 : 1;
                    if (($i + seatsNeed) > 8) {
                        alert('Chon toi da 8 ghe');
                        return;
                    }

                    $i++;
                    $arrSeatHtml[row + col] = $seatCurrent.clone();
                    $seatCurrent.replaceWith(`<div class="seat d-inline-block mx-1 align-middle py-1 px-0 seat_enable"
                        id="Seat_${row + col}" choice="1" data-seat-type="${seatType}" data-seat-price="${price}" onclick="seatChoice('${row}', ${col}, ${price})"
                        style="background-color: #dc3545; cursor: pointer; width: 30px; height: 30px; line-height: 22px; font-size: 10px;
                        margin: 2px 0;"><i class="fa-solid text-light fa-check"></i>
                        </div>`)

                    $('#ticket_seats').append(`<p id="ticketSeat_${row + col}">${row + col}, </p>`);
                    $ticket_seats[row + col] = [row, col, price];
                    $sum += price;
                    recalcPaymentTotal();

                    if (isCouple && !internalSelect && pairSeat) {
                        seatChoice(row, pairSeat.col, pairSeat.price, true);
                    }
                }
            }
            checkSeats = () => {
                $seats = $('#Seats').find('.seat');
                for (let i = 0; i < $seats.length; i++) {
                    if ($seats[i].getAttribute('choice') === '1') {
                        seatLeft1 = $seats[i - 1].getAttribute('choice');
                        seatRight1 = $seats[i + 1].getAttribute('choice');
                        seatLeft2 = $seats[i - 2].getAttribute('choice');
                        seatRight2 = $seats[i + 2].getAttribute('choice');
                        if ($i >= 2) {
                            if (seatLeft1 === '0' && seatRight1 === '0') {
                                alert('Không để cách 1 ghế trống kế bên');
                                return false;
                            }
                            // if ((seatLeft2 === 'empty' && seatLeft1 === '0') && (seatRight1 === '1' && seatRight2 === '0')) {
                            //     return true;
                            // }
                        } else {
                            if ((seatLeft2 === false && seatLeft1 === '0') || (seatRight2 === false &&
                                    seatRight1 === '0')) {
                                alert('Không để trống ghế ngoài cùng');
                                return false;
                            }
                        }
                        console.log(seatLeft2 + ' ' + seatLeft1 + ' <> ' + seatRight1 + ' ' + seatRight2);
                        if ((seatLeft2 === '1' && seatLeft1 === '0') || (seatRight1 === '0' && seatRight2 ===
                                '1')) {
                            alert('Không để ghế trống kế bên');
                            return false;
                        }
                        if ((seatLeft2 === 'empty' && seatLeft1 === '0') || (seatRight2 === 'empty' &&
                                seatRight1 === '0')) {
                            alert('Không để ghế ngoài cùng');
                            return false;
                        }
                    }
                }
                return true;
            }

            $('#Seats').on('click', '.btn_next', (e) => {
                if (!checkSeats()) {
                    return;
                }
                $('.nav-link').removeClass('active text-warning').addClass('disabled text-secondary');

                // Add 'active' class to the corresponding nav-link
                $('a[href="#Combos"]').addClass('active text-warning').removeClass(
                    'disabled text-secondary');

                $('#seatChoiceNext').click();
                if ($i !== 0) {
                    $('#timer').remove();
                    $('#ticket_info').append(`<div class="card-footer" style="background: #2e292e;"><div id="timer"
                     class="d-block bg-light text-dark text-center fs-2 m-3"
                     style="width: 200px; height: 100px; line-height:100px">
                       </div></div>`)
                    var fiveMinutes = 60 * 10,
                        display = document.querySelector('#timer');
                    startTimer(fiveMinutes, display, $countdown);

                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "/tickets/create",
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            'ticketSeats': $ticket_seats,
                            'schedule': {{ $schedule->id }},
                        },
                        statusCode: {
                            200: function(data) {
                                $ticket_id = data.ticket_id;
                            },
                            401: function() {
                                alert("Ghế đã được đặt!!!");
                                window.location.reload();
                            }
                        }

                    });
                } else {
                    window.location.reload();
                    alert('Bạn chưa chọn ghế!!!');
                }
            })

            comboBack = () => {
                $('.nav-link').removeClass('active text-warning').addClass('disabled text-secondary');

                // Add 'active' class to the corresponding nav-link
                $('a[href="#Seats"]').addClass('active text-warning').removeClass(
                    'disabled text-secondary');
                $('#timer').remove();
                clearInterval($countdown.interval);
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                $.ajax({
                    url: "/tickets/delete",
                    type: 'DELETE',
                    data: {
                        'ticket_id': $ticket_id,
                    },
                });
            }

            comboNext = () => {
                $('.nav-link').removeClass('active text-warning').addClass('disabled text-secondary');

                // Add 'active' class to the corresponding nav-link
                $('a[href="#Payment"]').addClass('active text-warning').removeClass(
                    'disabled text-secondary');
                recalcPaymentTotal();
                $('#ticket_id').val($ticket_id);
                $check = jQuery.isEmptyObject($ticket_combos);
                if (!$check) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "/tickets/combo/create",
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            'ticket_id': $ticket_id,
                            'ticketCombos': $ticket_combos,
                        },
                        statusCode: {
                            200: function(data) {}
                        }
                    });
                }
            }

            $(".input_combo_block").keydown(function(event) {
                return false;
            });

            plusCombo = (id, price, comboName) => {
                $iCombo++;
                $inputCombo = $('#Combo_' + id).find('.input_combo');
                $inputCombo.val(parseInt($inputCombo.val()) + 1);
                if (parseInt($inputCombo.val()) > 4) {
                    $inputCombo.parent().find('.plus_combo').addClass('disabled');
                    return;
                }
                $inputCombo.parent().find('.minus_combo').removeClass('disabled');
                if (parseInt($inputCombo.val()) === 1)
                    $('#ticket_combos').append(
                        `<p id="ticketCombo_${id}">${comboName} x ${parseInt($inputCombo.val())}</p>`);
                else
                    $(`#ticketCombo_${id}`).replaceWith(
                        `<p id="ticketCombo_${id}">${comboName} x ${parseInt($inputCombo.val())}</p>`);
                $sum += price;
                recalcPaymentTotal();
                $ticket_combos[id] = [id, parseInt($inputCombo.val())];
                if ($inputCombo.val() === '4') {
                    $inputCombo.parent().find('.plus_combo').addClass('disabled');
                    return;
                }
            }

            minusCombo = (id, price, comboName) => {
                $inputCombo = $('#Combo_' + id).find('.input_combo');
                if ($iCombo !== 0) {
                    $iCombo--;
                }
                if (parseInt($inputCombo.val()) === 0) {
                    $inputCombo.parent().find('.minus_combo').addClass('disabled');
                    return;
                }
                $inputCombo.val(parseInt($inputCombo.val()) - 1);
                $inputCombo.parent().find('.plus_combo').removeClass('disabled');
                if (parseInt($inputCombo.val()) === 0) {
                    $(`#ticketCombo_${id}`).remove();
                } else {
                    $(`#ticketCombo_${id}`).replaceWith(
                        `<p id="ticketCombo_${id}">${comboName} x ${parseInt($inputCombo.val())}</p>`);
                }
                $sum -= price;
                recalcPaymentTotal();
                if (parseInt($inputCombo.val()) === 0) {
                    delete $ticket_combos[id];
                } else {
                    $ticket_combos[id] = [id, parseInt($inputCombo.val())];
                }
            }

            paymentNext = () => {
                // if (($('#point').val() % 1000) !== 0) {
                //     alert('điểm phải là bội số của 1000');
                //     return;
                // }
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                $.ajax({
                    url: "/payment",
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        'ticket_id': $ticket_id,
                        'totalPrice': $('#amount').val(),
                        'point': $('#pointHidden').val(),
                    },
                    statusCode: {
                        200: () => {
                            $holdState = true;
                            if ($ticket_id !== -1) {
                                $("#paymentForm").trigger("submit");
                            }
                        }
                    }
                });
            }



            paymentBack = () => {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                $.ajax({
                    url: "/tickets/combo/delete",
                    type: 'DELETE',
                    data: {
                        'ticket_id': $ticket_id,
                    },
                });
            }

            if (window.history && window.history.pushState) {

                window.history.pushState('forward', null, './tickets/' + {{ $schedule->id }});

                $(window).on('popstate', function() { //here you know that the back button is pressed
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "/tickets/delete",
                        type: 'DELETE',
                        dataType: 'json',
                        data: {
                            'ticket_id': $ticket_id,
                        },
                    });
                    window.location.replace('/movie/' + {{ $schedule->movie->id }});
                });

            }

            window.addEventListener('beforeunload', () => {
                if (!$holdState) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.ajax({
                        url: "/tickets/delete",
                        type: 'DELETE',
                        dataType: 'json',
                        data: {
                            'ticket_id': $ticket_id,
                        },
                    });
                }
            })

            // $('#point').bind('keyup', (e) => {
            //     $sum2 = $sum - $('#point').val()
            //     $('#ticketSeat_totalPrice').text($sum2.toLocaleString('vi-VN'));
            //     $('#amount').val($sum2);
            // })


            $('#btn_apply_discount').click(function() {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                var discount = $('#discount').val();
                $.ajax({
                    url: "/ticket_discount",
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        'discount': discount,
                        'schedule_id': {{ $schedule->id }},
                    },
                    success: function(data) {
                        if (data['success']) {
                            $('#disCode').text($('#discount').val());
                            $('#disPercent').text(data.percent + '%');
                            $('#disStatus').addClass('text-success').removeClass('text-danger')
                                .text('Áp dụng thành công');
                            $html =
                                `<td id="disCancel"><button type="button" id="disCancelBtn" class="btn btn-danger">Hủy áp dụng</button></td>`;
                            $('#disList').append($html);
                            discountPercent = parseInt(data.percent) || 0;
                            recalcPaymentTotal();
                            $('#hasDiscount').val(data.discount_id);
                        }
                        if (data['error']) {
                            $('#disCode').text($('#discount').val());
                            $('#disPercent').text('');
                            $('#disStatus').addClass('text-danger').removeClass('text-success')
                                .text(data['error']);
                        }
                    }
                });
            })

            $('#disList').on('click', '#disCancelBtn', (e) => {
                $('#disCode').text('');
                $('#disPercent').text('');
                $('#disStatus').removeClass('text-danger').text('');
                $('#disList').find('#disCancel').remove();
                discountPercent = 0;
                recalcPaymentTotal();
                $('#hasDiscount').val('false');
            })

            $('#point').on('input', function() {
                let value = parseInt($(this).val()) || 0;
                if (value < 0) value = 0;
                if (value > userPoint) value = userPoint;
                value = Math.floor(value / 1000) * 1000;
                pointUsed = value;
                $(this).val(pointUsed);
                recalcPaymentTotal();
            });

            @foreach ($room->seats as $seat)
                @if ($seat->status == 1)
                    @foreach ($tickets as $ticket)
                        @foreach ($ticket->ticketSeats as $ticketSeat)
                            @if ($seat->row == $ticketSeat->row && $seat->col == $ticketSeat->col)
                                $('#Seats').find('#Seat_{{ $seat->row . $seat->col }}').replaceWith(`<div class="d-inline-block mx-1 align-middle py-1 px-0  text-dark
            disabled" choice="1" style="background-color: #c3c3c3; width: 30px; height: 30px; line-height: 22px; font-size: 10px; margin: 2px 0;">
                                {{ $seat->row . $seat->col }}
            </div>`)
                            @endif
                        @endforeach
                    @endforeach
                @endif
            @endforeach
        })
    </script>
@endsection


