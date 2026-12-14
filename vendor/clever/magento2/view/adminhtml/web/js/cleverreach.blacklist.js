(function () {
    document.addEventListener('DOMContentLoaded', function () {
        let filterType = document.getElementById('filter-select');
        let emailContainer = document.getElementById('email-label-container');
        let patternContainer = document.getElementById('pattern-label-container');

        document.querySelector('.toggle-button').addEventListener('click', function() {
            this.parentNode.classList.toggle('active');
        });

        filterType.addEventListener('change', changeEmailFilterType);

        function changeEmailFilterType() {
            if(filterType.value === 'static') {
                emailContainer.style.display = 'block';
                patternContainer.style.display = 'none';
            } else {
                emailContainer.style.display = 'none';
                patternContainer.style.display = 'block';
            }
        }
    });
})();
