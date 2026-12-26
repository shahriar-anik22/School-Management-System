// Search table rows
document.querySelectorAll('.search').forEach(box => box.addEventListener('input', () => {
  document.querySelectorAll('table tr:not(:first-child)').forEach(row => {
    row.hidden = !row.textContent.toLowerCase().includes(box.value.toLowerCase());
  });
}));
document.getElementById('allPresent')?.addEventListener('click', () => {
  document.querySelectorAll('.sheet select').forEach(s => s.value = 'Present');
});
document.getElementById('print')?.addEventListener('click', () => print());
