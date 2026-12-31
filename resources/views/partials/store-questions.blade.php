{{-- أسئلة الخدمة كحقول. Used before payment, and after it for orders paid without answers. --}}
@foreach(array_values($product->text('questions') ?? []) as $i => $question)
<div class="field"><label for="answer-{{ $id ?? 0 }}-{{ $i }}">{{ $i + 1 }}. {{ $question }}</label><textarea class="input" id="answer-{{ $id ?? 0 }}-{{ $i }}" name="answers[{{ $i }}]" rows="3" maxlength="3000" required>{{ old('answers.'.$i, $answers[$i] ?? '') }}</textarea>@error('answers.'.$i)<span class="error">{{ $message }}</span>@enderror</div>
@endforeach
