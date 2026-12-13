@extends('layouts.community')

@section('content')
    <div class="auth-wrap" style="max-width:640px">
        <div class="card">
            <div class="card-header"><h1 style="font-size:1.3rem;margin:0">{{ __('community.conversations.new') }}</h1></div>
            <div class="card-body">
                <form method="post" action="{{ route('conversations.store') }}">
                    @csrf
                    <div class="form-group">
                        <label class="form-label" for="recipients">{{ __('community.conversations.recipients') }}</label>
                        <input class="input" type="text" id="recipients" name="recipients" required maxlength="500" value="{{ old('recipients', $recipient) }}" placeholder="usuario1, usuario2">
                        <p class="form-hint">{{ __('community.conversations.recipients_hint') }}</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="subject">{{ __('community.conversations.subject') }}</label>
                        <input class="input" type="text" id="subject" name="subject" required maxlength="255" value="{{ old('subject') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="message">{{ __('community.conversations.message_placeholder') }}</label>
                        <textarea class="textarea" id="message" name="message" rows="8" required maxlength="20000">{{ old('message') }}</textarea>
                    </div>
                    <button class="btn" type="submit">{!! icon('send', 'icon', 16) !!} {{ __('community.conversations.send_message') }}</button>
                </form>
            </div>
        </div>
    </div>
@endsection
