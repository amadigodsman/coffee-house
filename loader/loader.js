// Professional Preloader with simulated progress
(function () {
    let progress = 0;
    const progressBar = document.getElementById('loader-progress');
    const percentageSpan = document.getElementById('loader-percentage');
    const statusSpan = document.getElementById('loader-status');
    let progressInterval;
    let resourcesLoaded = false;
    let minTimeReached = false;

    // Update progress UI
    function updateProgress(value) {
        progress = Math.min(value, 100);
        if (progressBar) progressBar.style.width = progress + '%';
        if (percentageSpan) percentageSpan.innerText = Math.floor(progress) + '%';

        // Update status message based on progress
        if (statusSpan) {
            if (progress < 20) statusSpan.innerText = 'WAKING UP...';
            else if (progress < 40) statusSpan.innerText = 'GRINDING BEANS...';
            else if (progress < 60) statusSpan.innerText = 'BREWING ESPRESSO...';
            else if (progress < 80) statusSpan.innerText = 'STEAMING MILK...';
            else if (progress < 100) statusSpan.innerText = 'POURING PERFECT CUP...';
            else statusSpan.innerText = 'READY!';
        }
    }

    // Simulate progress increment
    function startSimulatedProgress() {
        progressInterval = setInterval(() => {
            if (progress < 90) {
                // Slow down as it approaches 90
                const increment = progress < 50 ? 3 : (progress < 75 ? 2 : 1);
                updateProgress(progress + increment);
            } else if (progress >= 90 && progress < 95) {
                updateProgress(progress + 0.5);
            }
        }, 80);
    }

    // Finish loading: ensure progress reaches 100 then hide
    function finishLoading() {
        if (progressInterval) clearInterval(progressInterval);

        // Quickly reach 100%
        const finalInterval = setInterval(() => {
            if (progress < 100) {
                updateProgress(progress + Math.max(1, (100 - progress) / 5));
            } else {
                clearInterval(finalInterval);
                // Minimum display time for smoothness (0.8 seconds after 100%)
                setTimeout(() => {
                    const preloader = document.getElementById('preloader');
                    if (preloader) {
                        preloader.classList.add('fade-out');
                        setTimeout(() => {
                            preloader.style.display = 'none';
                        }, 600);
                    }
                }, 200);
            }
        }, 30);
    }

    // When window fully loaded
    window.addEventListener('load', function () {
        resourcesLoaded = true;
        // If progress already at 100 or near, finish; else let progress catch up
        if (progress >= 95) {
            finishLoading();
        } else {
            // Ensure we finish within 300ms after load
            setTimeout(() => {
                finishLoading();
            }, 300);
        }
    });

    // Fallback: force hide after 5 seconds max
    setTimeout(() => {
        if (document.getElementById('preloader') && document.getElementById('preloader').style.display !== 'none') {
            finishLoading();
        }
    }, 5000);

    // Start the simulated progress
    startSimulatedProgress();

    // Optional: detect if page is already loaded (e.g., from cache)
    if (document.readyState === 'complete') {
        resourcesLoaded = true;
        finishLoading();
    }
})();