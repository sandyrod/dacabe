@if(isset($birthdayReminders) && $birthdayReminders->isNotEmpty())
    <section class="card border-0 shadow-sm mb-4" role="status"
        style="border-radius:16px;background:linear-gradient(115deg,#fff1f2 0%,#fff8ed 58%,#fff 100%);border-left:6px solid #d94668 !important;">
        <div class="card-body">
            <div class="d-flex align-items-center mb-3">
                <div class="mr-3 d-flex align-items-center justify-content-center"
                    style="width:50px;height:50px;flex:0 0 50px;border-radius:14px;background:#ffe0e6;color:#c0264b;">
                    <i class="fas fa-birthday-cake fa-lg" aria-hidden="true"></i>
                </div>
                <div>
                    <h2 class="h5 mb-1" style="color:#74243b;">Cumpleaños de vendedores</h2>
                    <p class="text-muted mb-0">Un buen momento para hacerles llegar una felicitación.</p>
                </div>
            </div>
            <div class="row">
                @foreach($birthdayReminders as $reminder)
                    <div class="col-12 col-md-6 mb-2">
                        <div class="d-flex align-items-center justify-content-between p-3 h-100"
                            style="border:1px solid #f3c8d1;border-radius:12px;background:rgba(255,255,255,.82);">
                            <div class="mr-2">
                                <div class="font-weight-bold" style="color:#4a2632;">{{ $reminder['name'] }}</div>
                                <small class="text-muted">{{ $reminder['birthday']->format('d/m') }}</small>
                            </div>
                            <span class="badge {{ $reminder['days_until'] === 0 ? 'badge-danger' : 'badge-warning' }} px-3 py-2">
                                {{ $reminder['days_until'] === 0 ? 'HOY' : 'MAÑANA' }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
