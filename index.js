function runSearch(){
 const value=document.getElementById('searchInput').value.trim();
 alert(value ? 'Searching for: '+value : 'Please type something first');
}
window.addEventListener('scroll',()=>{
 document.querySelector('header').style.padding = window.scrollY>40 ? '12px 7%' : '18px 7%';
});