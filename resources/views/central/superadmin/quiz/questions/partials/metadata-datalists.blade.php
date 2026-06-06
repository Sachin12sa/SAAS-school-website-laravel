<datalist id="quiz-class-options">
    @foreach(($selectors['classes'] ?? collect()) as $class)
        <option value="{{ $class['id'] }}">{{ $class['label'] }}</option>
    @endforeach
</datalist>

<datalist id="quiz-subject-options">
    @foreach(($selectors['subjects'] ?? collect()) as $subject)
        <option value="{{ $subject['id'] }}">{{ $subject['label'] }}</option>
    @endforeach
</datalist>

<datalist id="quiz-chapter-options">
    @foreach(($selectors['chapters'] ?? collect()) as $chapter)
        <option value="{{ $chapter['id'] }}">{{ $chapter['label'] }}</option>
    @endforeach
</datalist>

<datalist id="quiz-topic-options">
    @foreach(($selectors['topics'] ?? collect()) as $topic)
        <option value="{{ $topic['id'] }}">{{ $topic['label'] }}</option>
    @endforeach
</datalist>
