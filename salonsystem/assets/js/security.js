

(function() {
   
    window.history.forward();

    function preventBack() {
        window.history.forward();
    }

   
    setTimeout(preventBack, 0);

    // Prevent caching when the user logs out or navigates back
    window.onunload = function() {
        null;
    };
})();
