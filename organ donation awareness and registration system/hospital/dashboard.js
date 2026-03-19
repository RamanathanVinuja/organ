console.log("Dashboard Loaded");

/* BAR CHART */

const ctx = document.getElementById('myChart');

new Chart(ctx, {
type: 'bar',
data: {
labels: ['Donors','Requests','Blood Alert','Brain Death'],
datasets: [{
label: 'Hospital Data',
data: [
document.querySelectorAll(".card h3")[0].innerText,
document.querySelectorAll(".card h3")[1].innerText,
document.querySelectorAll(".card h3")[2].innerText,
document.querySelectorAll(".card h3")[3].innerText
],
backgroundColor:[
"#0ea5e9",
"#22c55e",
"#ef4444",
"#f59e0b"
]
}]
},
options: {
responsive:true
}
});


/* LINE CHART */

const ctx2 = document.getElementById('lineChart');

new Chart(ctx2, {
type: 'line',
data: {
labels: ['Jan','Feb','Mar','Apr','May','Jun'],
datasets: [{
label: 'Monthly Requests',
data: [5,8,6,12,9,15],
borderColor:'#0ea5e9',
backgroundColor:'rgba(14,165,233,0.2)',
fill:true,
tension:0.4
}]
},
options:{
responsive:true
}
});