{{-- The browser writes its own form hints in the browser's language; use the page language instead. --}}
<script>
(function () {
    const messages = {
        valueMissing: @json(__('This field is required.')),
        typeMismatch: @json(__('Please enter a valid email address.')),
        tooShort: @json(__('This value is too short.')),
        patternMismatch: @json(__('The format is not valid.'))
    };
    document.addEventListener('invalid', function (event) {
        const field = event.target;
        field.setCustomValidity('');
        const problem = Object.keys(messages).find(key => field.validity[key]);
        if (problem) field.setCustomValidity(messages[problem]);
    }, true);
    ['input', 'change'].forEach(type => document.addEventListener(type, function (event) {
        if (event.target.setCustomValidity) event.target.setCustomValidity('');
    }, true));
})();
</script>
