/* EstatePk static demo — sample data + filters, forms and stats.
   Data is saved in localStorage only (this browser). */
"use strict";

var DEMO_KEY = "estatepk-demo-v1";

var SAMPLE = [
  { id: 1, title: "1 Kanal Modern House, DHA Phase 6", type: "house", purpose: "sale", city: "Lahore", location: "DHA Phase 6", price: 45000000, size: 1089, bedrooms: 5, bathrooms: 6, status: "available" },
  { id: 2, title: "10 Marla House, Gulberg Block C", type: "house", purpose: "sale", city: "Lahore", location: "Gulberg III", price: 22500000, size: 545, bedrooms: 4, bathrooms: 5, status: "available" },
  { id: 3, title: "2 Bed Apartment, Clifton Block 5", type: "apartment", purpose: "sale", city: "Karachi", location: "Clifton Block 5", price: 18000000, size: 1200, bedrooms: 2, bathrooms: 2, status: "available" },
  { id: 4, title: "5 Marla Plot, Bahria Town Sector C", type: "plot", purpose: "sale", city: "Islamabad", location: "Bahria Town", price: 6500000, size: 223, bedrooms: 0, bathrooms: 0, status: "available" },
  { id: 5, title: "3 Bed Apartment for Rent, E-11", type: "apartment", purpose: "rent", city: "Islamabad", location: "E-11/3", price: 85000, size: 1050, bedrooms: 3, bathrooms: 3, status: "available" },
  { id: 6, title: "Corner Shop, Commercial Market", type: "commercial", purpose: "rent", city: "Rawalpindi", location: "Commercial Market", price: 120000, size: 600, bedrooms: 0, bathrooms: 1, status: "available" }
];

function loadDemo() {
  try {
    var raw = localStorage.getItem(DEMO_KEY);
    if (raw) { return JSON.parse(raw); }
  } catch (err) { /* storage unavailable — use sample only */ }
  return { properties: SAMPLE, inquiries: [], visits: [] };
}

function saveDemo(state) {
  try { localStorage.setItem(DEMO_KEY, JSON.stringify(state)); }
  catch (err) { /* read-only storage — demo still works in memory */ }
}

function money(n) {
  return "PKR " + Number(n).toLocaleString("en-PK");
}

function fillSelect(sel, props) {
  sel.innerHTML = "";
  var first = document.createElement("option");
  first.value = "";
  first.textContent = "Choose a property";
  sel.appendChild(first);
  props.forEach(function (p) {
    var o = document.createElement("option");
    o.value = String(p.id);
    o.textContent = p.title + " — " + p.city;
    sel.appendChild(o);
  });
}

function cardHtml(p) {
  return '<article class="card">' +
    '<div class="card-body">' +
    '<h3 class="card-title">' + p.title + '</h3>' +
    '<p class="meta">' + p.city + " · " + p.location + " · " + p.type + " for " + p.purpose + '</p>' +
    '<p class="price">' + money(p.price) + '</p>' +
    '<p class="meta">' + p.size + ' ' + (p.type === "plot" ? "sq ft" : "sq ft") +
    (p.bedrooms ? " · " + p.bedrooms + " bed" : "") +
    (p.bathrooms ? " · " + p.bathrooms + " bath" : "") + '</p>' +
    '</div></article>';
}

function render() {
  var state = loadDemo();
  var city = document.getElementById("s-city").value;
  var type = document.getElementById("s-type").value;
  var purpose = document.getElementById("s-purpose").value;
  var max = Number(document.getElementById("s-max").value || 0);

  var shown = state.properties.filter(function (p) {
    if (city && p.city !== city) { return false; }
    if (type && p.type !== type) { return false; }
    if (purpose && p.purpose !== purpose) { return false; }
    if (max && p.price > max) { return false; }
    return true;
  });

  var grid = document.getElementById("listingGrid");
  grid.innerHTML = shown.map(cardHtml).join("");

  document.getElementById("emptyState").hidden = shown.length !== 0;
  document.getElementById("resultCount").textContent =
    shown.length + " of " + state.properties.length + " listings shown";

  /* city filter options, built once per render */
  var citySel = document.getElementById("s-city");
  var current = citySel.value;
  var cities = state.properties.map(function (p) { return p.city; })
    .filter(function (c, i, a) { return a.indexOf(c) === i; }).sort();
  citySel.innerHTML = '<option value="">All cities</option>';
  cities.forEach(function (c) {
    var o = document.createElement("option");
    o.value = c; o.textContent = c;
    citySel.appendChild(o);
  });
  citySel.value = current;

  fillSelect(document.getElementById("i-prop"), state.properties);
  fillSelect(document.getElementById("v-prop"), state.properties);

  /* stat cards */
  var stats = document.getElementById("stats");
  var active = state.properties.filter(function (p) { return p.status === "available"; }).length;
  stats.innerHTML =
    '<div class="stat"><p class="num">' + state.properties.length + '</p><p class="label">Total listings</p></div>' +
    '<div class="stat"><p class="num">' + active + '</p><p class="label">Active</p></div>' +
    '<div class="stat"><p class="num">' + state.inquiries.length + '</p><p class="label">Inquiries</p></div>' +
    '<div class="stat"><p class="num">' + state.visits.length + '</p><p class="label">Visit requests</p></div>';
}

function validText(el) {
  if (!el.value.trim()) {
    el.classList.add("invalid");
    return false;
  }
  el.classList.remove("invalid");
  return true;
}

document.addEventListener("DOMContentLoaded", function () {
  render();

  document.getElementById("searchForm").addEventListener("submit", function (e) {
    e.preventDefault();
    render();
  });
  document.getElementById("resetBtn").addEventListener("click", function () {
    document.getElementById("s-city").value = "";
    document.getElementById("s-type").value = "";
    document.getElementById("s-purpose").value = "";
    document.getElementById("s-max").value = "";
    render();
  });

  document.getElementById("inquiryForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var ok = [validText(document.getElementById("i-name")),
              validText(document.getElementById("i-contact")),
              validText(document.getElementById("i-msg"))].every(Boolean);
    var prop = document.getElementById("i-prop").value;
    if (!ok || !prop) { return; }
    var state = loadDemo();
    state.inquiries.push({ propertyId: Number(prop), name: document.getElementById("i-name").value.trim(), createdAt: new Date().toISOString() });
    saveDemo(state);
    document.getElementById("inqOk").textContent = "Inquiry sent — the listing owner will reply soon.";
    e.target.reset();
    render();
  });

  document.getElementById("visitForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var prop = document.getElementById("v-prop").value;
    var date = document.getElementById("v-date").value;
    var time = document.getElementById("v-time").value;
    if (!prop || !date || !time) { return; }
    var state = loadDemo();
    state.visits.push({ propertyId: Number(prop), visitDate: date, visitTime: time, status: "pending" });
    saveDemo(state);
    document.getElementById("visOk").textContent = "Visit requested for " + date + " at " + time + ".";
    e.target.reset();
    render();
  });
});