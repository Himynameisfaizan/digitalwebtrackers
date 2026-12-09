// Mobile dropdown toggle
document.querySelectorAll('.mobile-main-navigation .dropdown > a').forEach(item => {
    item.addEventListener('click', function(e){
        e.preventDefault(); // prevent link navigation
        const parentLi = this.parentElement;
        parentLi.classList.toggle('open');
        const submenu = parentLi.querySelector('.dropdown-menu');
        if(submenu){
            submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
        }
    });
});
