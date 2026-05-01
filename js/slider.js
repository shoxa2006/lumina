document.addEventListener('DOMContentLoaded', () => {
    // Select elements securely
    const container = document.querySelector('.slider-container');
    if (!container) return; // Stop if no slider exists

    const slides = container.querySelectorAll('.slide');
    const dots = container.querySelectorAll('.dot');
    const nextBtn = container.querySelector('.nav-btn.next'); // Specific class selector
    const prevBtn = container.querySelector('.nav-btn.prev');

    let currentSlide = 0;
    const totalSlides = slides.length;
    let slideInterval;

    if (totalSlides > 0) {
        // ... (Keep your existing showSlide function) ...
        function showSlide(index) {
            if (index >= totalSlides) currentSlide = 0;
            else if (index < 0) currentSlide = totalSlides - 1;
            else currentSlide = index;

            slides.forEach(s => s.classList.remove('active'));
            dots.forEach(d => d.classList.remove('active'));

            slides[currentSlide].classList.add('active');
            if(dots[currentSlide]) dots[currentSlide].classList.add('active');
        }

        // Auto Play
        function startAutoPlay() {
            clearInterval(slideInterval);
            slideInterval = setInterval(() => showSlide(currentSlide + 1), 6000);
        }

        // Event Listeners (With Safety Checks)
        if (nextBtn) {
            nextBtn.addEventListener('click', (e) => {
                e.preventDefault(); // Stop any default button behavior
                showSlide(currentSlide + 1);
                startAutoPlay(); // Reset timer
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', (e) => {
                e.preventDefault();
                showSlide(currentSlide - 1);
                startAutoPlay();
            });
        }

        // Dots
        dots.forEach(dot => {
            dot.addEventListener('click', (e) => {
                const index = parseInt(e.target.dataset.slide);
                showSlide(index);
                startAutoPlay();
            });
        });

        // Initialize
        showSlide(0);
        startAutoPlay();
    }
});