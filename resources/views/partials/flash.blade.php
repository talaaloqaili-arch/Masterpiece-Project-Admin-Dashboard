@if(session('success'))
  <div class="flash flash-success" role="status" data-autohide>
    <i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span>
    <button class="flash-x" type="button" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
  </div>
@endif
@if(session('error'))
  <div class="flash flash-error" role="alert">
    <i class="fa-solid fa-circle-exclamation"></i><span>{{ session('error') }}</span>
    <button class="flash-x" type="button" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
  </div>
@endif
@if($errors->any() && ! ($hideErrorSummary ?? false))
  <div class="flash flash-error" role="alert">
    <i class="fa-solid fa-circle-exclamation"></i>
    <div>
      <strong>Please fix the following:</strong>
      <ul>
        @foreach($errors->all() as $message)
          <li>{{ $message }}</li>
        @endforeach
      </ul>
    </div>
    <button class="flash-x" type="button" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
  </div>
@endif
