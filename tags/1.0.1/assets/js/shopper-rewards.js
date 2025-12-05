(function($){
  // Reserved for future UI interactions (popups, animations)
  $(function(){
    // No-op for now (real plugin, just minimal JS).
  });
})(jQuery);

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.shopre-bar-fill').forEach(function(bar) {
        const progress = bar.getAttribute('data-progress');
        if (progress) {
            bar.style.width = progress + '%';
        }
    });
});
