document.addEventListener('DOMContentLoaded', () => {
   document.querySelectorAll('.color-options button').forEach(btn => {
     btn.addEventListener('click', () => {
       document.querySelectorAll('.color-options button').forEach(b => b.classList.remove('active'));
       btn.classList.add('active');
     });
   });
   document.querySelectorAll('.capacity-options button').forEach(btn => {
     btn.addEventListener('click', () => {
       document.querySelectorAll('.capacity-options button').forEach(b => b.classList.remove('active'));
       btn.classList.add('active');
     });
   });
 });
 