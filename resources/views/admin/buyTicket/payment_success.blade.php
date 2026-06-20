@extends('admin.layout.index')

@section('content')
    <div class="container-fluid py-4">
        <div class="card">
            <div class="card-body text-center py-5">
                <h4 class="text-success mb-3">Thanh toán thành công</h4>
                <p class="mb-1">Mã {{ $documentName ?? 'vé' }}: <strong>#{{ $ticket->code }}</strong></p>
                <p class="text-secondary mb-4">File PDF {{ $documentName ?? 'vé' }} đang được tải xuống.</p>

                <a class="btn btn-primary" href="{{ $downloadUrl }}">
                    Tải lại PDF
                </a>
                <a class="btn btn-outline-secondary ms-2" href="{{ $backUrl ?? url('admin/buyTicket') }}">
                    Quay lại
                </a>
            </div>
        </div>
    </div>

    <iframe src="{{ $downloadUrl }}" class="d-none" title="pdf-download"></iframe>
@endsection

@section('scripts')
    <script>
        Swal.fire({
            title: 'Thanh toán thành công',
            text: 'File PDF {{ $documentName ?? 'vé' }} đang được tải xuống.',
            icon: 'success',
            confirmButtonText: 'Ok'
        });
    </script>
@endsection
