// عداد متحرك للإحصائيات
function animateValue(id, start, end, duration) {
  let obj = document.getElementById(id);
  let range = end - start;
  let current = start;
  let increment = end > start ? 1 : -1;
  let stepTime = Math.abs(Math.floor(duration / range));

  let timer = setInterval(function () {
    current += increment;
    obj.textContent = "+" + current.toLocaleString();
    if (current == end) {
      clearInterval(timer);
    }
  }, stepTime);
}

// تشغيل عند تحميل الصفحة
window.onload = function () {
  animateValue("stat1", 0, 50, 2000);
  animateValue("stat2", 0, 500, 2000);
  animateValue("stat3", 0, 5000, 2000);
  animateValue("stat4", 0, 10000, 2000);
};
