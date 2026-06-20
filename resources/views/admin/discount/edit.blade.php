<form action="admin/discount/edit/{!! $value['id'] !!}" method="POST">
    @csrf
    <div class="modal fade" id="editDiscount{!! $value['id'] !!}" tabindex="-1" aria-labelledby="discount_title" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="discount_title">@lang('lang.code'): {!! $value['code'] !!}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="theater_{!! $value['id'] !!}" class="form-control-label">@lang('lang.theater')</label>
                                    <select id="theater_{!! $value['id'] !!}" class="form-control" name="theater_id" @if(empty($showTheaterFilter)) disabled @endif>
                                        @if(!empty($showTheaterFilter))
                                            <option value="" @if(empty($value['theater_id'])) selected @endif>Tất cả rạp</option>
                                        @endif
                                        @foreach($theaters as $theater)
                                            <option value="{{ $theater->id }}" @if((int)$value['theater_id'] === (int)$theater->id) selected @endif>
                                                {{ $theater->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if(empty($showTheaterFilter) && !empty($currentTheaterId))
                                        <input type="hidden" name="theater_id" value="{{ $currentTheaterId }}">
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="code" class="form-control-label">@lang('lang.name')</label>
                                    <input class="form-control" id="name" type="text" value="{!! $value['name'] !!}" name="name">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="code" class="form-control-label">@lang('lang.code')</label>
                                    <input class="form-control" id="code" type="text" value="{!! $value['code'] !!}" name="code">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="percent" class="form-control-label">@lang('lang.percent')</label>
                                    <input class="form-control" id="percent" type="number" value="{!! $value['percent'] !!}" name="percent">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="quantity" class="form-control-label">@lang('lang.quantity')</label>
                                    <input class="form-control" id="quantity" type="number" value="{!! $value['quantity'] !!}" name="quantity" >
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label for="expires_at_{!! $value['id'] !!}" class="form-control-label">Thời gian hết hạn</label>
                                    <input class="form-control" id="expires_at_{!! $value['id'] !!}" type="datetime-local" name="expires_at"
                                           value="{{ $value->expires_at ? $value->expires_at->format('Y-m-d\TH:i') : '' }}" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn bg-gradient-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn bg-gradient-info">Save</button>
                </div>

            </div>
        </div>
    </div>
</form>
