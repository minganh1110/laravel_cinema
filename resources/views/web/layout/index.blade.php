<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Client Cinema</title>
    <!-- Google Search -->
    <meta name="google-site-verification" content="1PaYB4dlqRjhgBy-jyq5O89I4a8BzAc3d1E_s1BXLPs" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="telephone=no" name="format-detection">

    <base href="{{ asset('') }}">

    <link rel="icon" type="image/png" href="images/favicon/cinema.png ">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css"
        integrity="sha512-t4GWSVZO1eC8BM339Xd7Uphw5s17a86tIZIj8qRxhnKub6WoyhnrxeCIMeAqBPgdZGlCcG2PrZjMc+Wr78+5Xg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Fonts -->
    <!-- Font awesome - icon font -->
    <link href="/web_assets/fonts/fontawesome/css/all.css" rel="stylesheet" />

    {{-- select2 --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    {{-- Owl Carousel --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.css"
        integrity="sha512-UTNP5BXLIptsaj5WdKFrkFov94lDx+eBvbKyoe1YAfjeRPC+gT5kyZ10kOHCfNZqEui1sxmqvodNUx3KbuYI/A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.css"
        integrity="sha512-OTcub78R3msOCtY3Tc6FzeDJ8N9qvQn1Ph49ou13xgA9VsH9+LRxoFU6EqLhW4+PKRfU+/HReXmSZXHEkpYoOA=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    @yield('link_css')

    <style>
        a {
            text-decoration: none
        }

        .chatbot-toggle {
            position: fixed;
            right: 40px;
            bottom: 112px;
            width: 58px;
            height: 58px;
            border: none;
            border-radius: 50%;
            background: linear-gradient(145deg, #16b8d8 0%, #0d6efd 100%);
            color: #fff;
            box-shadow: 0 10px 22px rgba(13, 110, 253, .3);
            z-index: 2000;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .chatbot-toggle:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 26px rgba(13, 110, 253, .36);
        }

        .chatbot-toggle:focus {
            outline: 3px solid rgba(13, 110, 253, .22);
            outline-offset: 3px;
        }

        .zalo-chat-widget {
            right: 32px !important;
            left: auto !important;
        }

        .zalo-chat-widget iframe {
            right: 32px !important;
            left: auto !important;
        }

        .chatbot-box {
            position: fixed;
            right: 24px;
            bottom: 184px;
            width: 392px;
            max-width: calc(100vw - 24px);
            background: #f4f7fb;
            border: 1px solid #dce5f2;
            border-radius: 18px;
            box-shadow: 0 20px 48px rgba(15, 23, 42, .25);
            overflow: hidden;
            z-index: 2000;
            display: none;
        }

        .chatbot-header {
            padding: 14px 16px;
            background: linear-gradient(120deg, #0f172a, #104e64 55%, #166534);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 20px;
        }

        .chatbot-header small {
            display: block;
            font-size: 12px;
            font-weight: 500;
            opacity: .9;
        }

        .chatbot-messages {
            height: 280px;
            overflow-y: auto;
            padding: 12px;
            background: #f4f7fb;
        }

        .chatbot-msg {
            margin-bottom: 8px;
            padding: 10px 12px;
            border-radius: 12px;
            max-width: 90%;
            line-height: 1.45;
            white-space: pre-wrap;
            font-size: 14px;
        }

        .chatbot-msg.user {
            margin-left: auto;
            background: #dbeafe;
            color: #0f3d8a;
            border: 1px solid #bfdbfe;
        }

        .chatbot-msg.bot {
            margin-right: auto;
            background: #e5ebf5;
            color: #1f2937;
            border: 1px solid #d6deea;
        }

        .chatbot-quick {
            padding: 4px 12px 12px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: #f4f7fb;
            border-top: 1px solid #e4e9f2;
        }

        .chatbot-quick button {
            border: 1px solid #d4deea;
            border-radius: 12px;
            background: #fff;
            color: #1f2937;
            font-size: 13px;
            font-weight: 600;
            padding: 9px 10px;
        }

        .chatbot-form {
            display: flex;
            gap: 8px;
            border-top: 1px solid #e4e9f2;
            padding: 10px 12px 12px;
            background: #fff;
        }

        .chatbot-form input {
            flex: 1;
            border: 1px solid #cfdae8;
            border-radius: 24px;
            padding: 10px 14px;
            font-size: 14px;
        }

        .chatbot-form button {
            border: none;
            border-radius: 999px;
            width: 40px;
            height: 40px;
            background: #16a34a;
            color: #fff;
            font-weight: 700;
            padding: 0;
            font-size: 18px;
        }

        @media (max-width: 576px) {
            .chatbot-box {
                right: 12px;
                bottom: 172px;
                width: calc(100vw - 24px);
            }

            .chatbot-toggle {
                right: 26px;
                bottom: 98px;
                width: 54px;
                height: 54px;
                font-size: 22px;
            }

            .zalo-chat-widget,
            .zalo-chat-widget iframe {
                right: 18px !important;
                left: auto !important;
            }
        }

        @yield('css')
    </style>
</head>

<body>
    <div class="wrapper">
        {{-- Header --}}
        @include('web.common.header')

        {{-- Search  --}}
        {{-- @include('web.common.search') --}}

        {{-- Warning  --}}
        @if (count($errors) > 0)
            <div class="alert alert-danger">
                @foreach ($errors->all() as $arr)
                    {{ $arr }}<br>
                @endforeach
            </div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning">
                {{ session('warning') }}
            </div>
        @endif
        @if (session('danger'))
            <div class="alert alert-danger">
                {{ session('danger') }}
            </div>
        @endif
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')

        {{-- Footer --}}
        @include('web.common.footer')

    </div>

    {{-- login --}}
    @include('web.common.login')

        <button class="chatbot-toggle" id="chatbotToggle" type="button" title="TheSunBot" aria-label="Mở TheSunBot">
            <i class="fa-solid fa-comments"></i>
        </button>
    <div class="chatbot-box" id="chatbotBox">
        <div class="chatbot-header">
            <div style="font-size:28px;line-height:1;">🤖</div>
            <div>
                TheSunBot
                <small>Powered by TheSun AI</small>
            </div>
        </div>
        <div class="chatbot-messages" id="chatbotMessages">
            <div class="chatbot-msg bot">Xin chào, mình là TheSunBot. Mình có thể hỗ trợ phim, lịch chiếu, giá vé và cách đặt vé.</div>
            <div class="chatbot-msg bot">Bạn có thể chọn nhanh bên dưới hoặc nhập câu hỏi tự do.</div>
        </div>
        <div class="chatbot-quick">
            <button type="button" data-question="phim đang chiếu">Phim đang chiếu</button>
            <button type="button" data-question="phim sắp chiếu">Phim sắp chiếu</button>
            <button type="button" data-question="giá vé của từng vị trí ghế">Giá theo vị trí ghế</button>
            <button type="button" data-question="cách đặt vé">Cách đặt vé</button>
        </div>
        <form class="chatbot-form" id="chatbotForm">
            <input type="text" id="chatbotInput" placeholder="Ask me anything..." maxlength="1000">
            <button type="submit">→</button>
        </form>
    </div>
    <!-- Zalo -->
    <script src="https://sp.zalo.me/plugins/sdk.js"></script>

    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"
        integrity="sha512-VK2zcvntEufaimc+efOYi622VN5ZacdnufnmX7zIhCPmjhKnOi9ZDMtg1/ug5l183f19gG1/cBstPO4D8N/Img=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <!-- JQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.js" integrity="sha256-JlqSTELeR4TLqP0OG9dxM7yDPqX1ox/HfgiSLBj8+kM="
        crossorigin="anonymous"></script>

    <!-- select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- html2Canvas -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"
        integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    {{-- Owl Carousel --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.js"
        integrity="sha512-gY25nC63ddE0LcLPhxUJGFxa2GoIyA5FLym4UJqHDEMHjp8RET6Zn/SHo1sltt3WuVtqfyxECP38/daUc/WVEA=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    {{-- CKeditor --}}
    <script src="https://cdn.ckeditor.com/ckeditor5/38.1.1/classic/ckeditor.js"></script>

    <script>
        (function() {
            const toggle = document.getElementById('chatbotToggle');
            const box = document.getElementById('chatbotBox');
            const form = document.getElementById('chatbotForm');
            const input = document.getElementById('chatbotInput');
            const messages = document.getElementById('chatbotMessages');
            const quickButtons = document.querySelectorAll('.chatbot-quick button');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            function appendMessage(text, type) {
                const div = document.createElement('div');
                div.className = 'chatbot-msg ' + type;
                div.textContent = text;
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
                return div;
            }

            toggle.addEventListener('click', function() {
                box.style.display = box.style.display === 'block' ? 'none' : 'block';
            });

            quickButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    input.value = btn.getAttribute('data-question') || '';
                    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                });
            });

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const message = input.value.trim();
                if (!message) return;

                appendMessage(message, 'user');
                input.value = '';
                const loadingNode = appendMessage('Đang trả lời...', 'bot');

                try {
                    const res = await fetch('/chatbot/ask', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: JSON.stringify({ message })
                    });

                    const data = await res.json();
                    loadingNode.remove();
                    appendMessage(data.reply || 'Xin lỗi, hiện tại mình chưa trả lời được.', 'bot');
                } catch (err) {
                    loadingNode.remove();
                    appendMessage('Lỗi kết nối chatbot. Vui lòng thử lại sau.', 'bot');
                }
            });
        })();
    </script>

    @yield('js')
</body>

</html>

