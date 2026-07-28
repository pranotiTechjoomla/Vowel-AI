/*PWA*/
if (
  "serviceWorker" in navigator) {
  window.addEventListener("load", function() {
    navigator.serviceWorker
      .register("/serviceWorker.js")
      .then(res => console.log("service worker registered"))
      .catch(err => console.log("service worker not registered", err))
  })
}
/*PWA*/

jQuery(document).ready(function () {
  if (screen.width >= 1200) {
    var ypos = window.pageYOffset;
    if(ypos > 110) {
      jQuery('header').css({
        'height': 'auto',
        'padding': '0.875rem 0 0.5rem 0',
        'background': '#0b151e',
      });
    }
    else {
      jQuery('header').css({
        'height': 105+'px',
        'padding': '1rem',
        'background': 'transparent',
      });
    }

    window.addEventListener('scroll', customScroll);
    function customScroll() {
      var ypos = window.pageYOffset;
      if(ypos > 110) {
        jQuery('header').css({
          'height': 'auto',
          'padding': '0.875rem 0 0.5rem 0',
          'background': '#0b151e',
        });
      }
      else {
        jQuery('header').css({
          'height': 105+'px',
          'padding': '1rem',
          'background': 'transparent',
        });
      }
    }
  }
});

