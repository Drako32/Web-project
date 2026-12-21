/* TravelExplore frontend: all application data is loaded from the PHP API. */
const API_BASE = window.TRAVEL_EXPLORE_API_BASE || "http://localhost:8000/api/v1";
const TOKEN_KEY = "travelExploreJwt";
const USER_KEY = "travelExploreUser";
let currentUser = null;
try { currentUser = JSON.parse(localStorage.getItem(USER_KEY) || "null"); }
catch (_) { localStorage.removeItem(USER_KEY); }
if (!localStorage.getItem(TOKEN_KEY)) currentUser = null;
let destinations = [], guides = [], favorites = [], bookings = [], reviews = [];

function authToken() { return localStorage.getItem(TOKEN_KEY); }
function saveSession(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
    currentUser = user;
    updateNavigation();
}
function clearSession() {
    localStorage.removeItem(TOKEN_KEY); localStorage.removeItem(USER_KEY);
    currentUser = null; updateNavigation();
}
function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, c => ({ "&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#39;" }[c]));
}
async function apiRequest(path, options = {}) {
    const headers = { "Accept":"application/json", ...(options.headers || {}) };
    if (options.body && typeof options.body !== "string") {
        headers["Content-Type"] = "application/json"; options.body = JSON.stringify(options.body);
    }
    if (authToken()) headers.Authorization = "Bearer " + authToken();
    const response = await fetch(API_BASE + path, { ...options, headers });
    const responseText = await response.text();
    let payload;
    try {
        payload = responseText ? JSON.parse(responseText) : {};
    } catch (_) {
        throw new Error(`The API returned invalid JSON (HTTP ${response.status}). Please check the backend response.`);
    }
    if (response.status === 401) {
        clearSession();
        if (!["login", "register"].includes((location.hash.slice(1) || "home"))) {
            alert("Your session has expired. Please log in again.");
            location.hash = "#login";
        }
        throw new Error(payload.error || "Please log in to continue.");
    }
    if (response.status === 403) throw new Error(payload.error || "You do not have permission to do that.");
    if (!response.ok || payload.success === false) throw new Error(payload.error || "The request could not be completed.");
    return payload;
}
async function loadData() {
    if (!authToken()) { const publicData = await Promise.all([apiRequest("/destinations"), apiRequest("/guides")]); destinations = publicData[0].data || []; guides = publicData[1].data || []; favorites = []; bookings = []; reviews = []; return; }
    const tasks = [
        apiRequest("/destinations"), apiRequest("/guides"),
        apiRequest("/favorites"), apiRequest("/bookings"), apiRequest("/reviews")
    ];
    const results = await Promise.all(tasks);
    [destinations,guides,favorites,bookings,reviews] = results.map(r => r.data || []);
}
function updateNavigation() {
    const nav = document.querySelector(".navbar-nav");
    if (!nav) return;
    const links = [
        ["Home","#home"],["Destinations","#destinations"],["Guides","#guides"],["About","#about"],
        ...(currentUser ? [["Favorites","#favorites"],["Dashboard","#dashboard"],["Profile","#profile"]] : []),
    ];
    nav.innerHTML = links.map(([label,url]) => `<li class="nav-item"><a class="nav-link" href="${url}">${label}</a></li>`).join("") +
        (currentUser
            ? `<li class="nav-item"><span class="nav-link small">${escapeHtml(currentUser.full_name)} (${escapeHtml(currentUser.role)})</span></li><li class="nav-item"><button class="btn btn-light btn-sm rounded-pill px-3" id="logoutButton">Log out</button></li>`
            : `<li class="nav-item"><a class="nav-link" href="#login">Login</a></li><li class="nav-item"><a class="btn btn-light btn-sm rounded-pill px-3" href="#register">Register</a></li>`);
}
function imageFor(place) {
    const name = String(place?.name || "").toLowerCase();

    // Keep each destination linked to its own landmark photo.
    if (name.includes("sarajevo")) return "images/sarajevo.jpg";
    if (name.includes("paris")) return "https://images.unsplash.com/photo-1704860031938-e67e9695e737?auto=format&fit=crop&w=1200&q=85";
    if (name.includes("rome") || name.includes("roma")) return "https://images.unsplash.com/photo-1740396512848-30482ffe9922?auto=format&fit=crop&w=1200&q=85";
    if (name.includes("barcelona")) return "https://static.independent.co.uk/2024/04/19/09/iStock-1301579230.jpg?width=1200";

    return "https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=1000&q=80";
}
function isFavorite(id) { return favorites.some(f => Number(f.destination_id) === Number(id)); }
function destinationCard(place) {
    const id = Number(place.destination_id);
    return `<div class="col-md-6 col-xl-4"><article class="destination-card">
      <div class="image-wrap"><img class="destination-image" src="${imageFor(place)}" alt="${escapeHtml(place.name)}" loading="lazy">
      ${currentUser ? `<button class="favorite-button ${isFavorite(id)?"is-favorite":""}" data-favorite="${id}" aria-label="Save ${escapeHtml(place.name)}">${isFavorite(id)?"♥":"♡"}</button>` : `<a class="favorite-button" href="#login" aria-label="Log in to save ${escapeHtml(place.name)}">♡</a>`}</div>
      <div class="destination-body"><div class="card-meta mb-2">${escapeHtml(place.country)} · ${escapeHtml(place.category || "")}</div>
      <h3>${escapeHtml(place.name)}</h3><p>${escapeHtml(place.description || "")}</p>
      <div class="d-flex justify-content-between align-items-center"><span class="card-meta">Estimated budget: ${escapeHtml(place.estimated_budget ?? "—")}</span>
      <a class="btn btn-outline-primary btn-sm rounded-pill px-3" href="#destination/${id}">Details</a></div></div></article></div>`;
}
function renderFeatured() {
    const area=document.getElementById("featuredDestinations"); if(area) area.innerHTML=destinations.slice(0,3).map(destinationCard).join("");
}
function renderDestinationList() {
    const area=document.getElementById("destinationList"); if(!area)return;
    area.innerHTML=destinations.map(destinationCard).join("");
    const count=document.getElementById("destinationCount"); if(count)count.textContent=destinations.length+" destinations";
}
function filterDestinations() {
    const search=document.getElementById("destinationSearch"), category=document.getElementById("categoryFilter"), area=document.getElementById("destinationList");
    if(!search||!category||!area)return;
    const q=search.value.toLowerCase(), c=category.value;
    const found=destinations.filter(d=>(`${d.name} ${d.country} ${d.description||""}`).toLowerCase().includes(q)&&(!c||d.category===c));
    area.innerHTML=found.length?found.map(destinationCard).join(''):'<div class="col-12"><div class="empty-state">No destinations found.</div></div>';
    const count=document.getElementById("destinationCount"); if(count)count.textContent=found.length+" destinations found";
}
async function loadDestinationWeather(city) {
    const area=document.getElementById("weatherResult"); if(!area)return;
    area.textContent="Loading current weather...";
    try {
        const data=(await apiRequest("/weather?city="+encodeURIComponent(city))).data;
        area.textContent=`${data.condition} · ${data.temperature_c}°C (feels like ${data.feels_like_c}°C). Humidity: ${data.humidity}%. Wind: ${data.wind_kph} km/h.`;
    } catch(e) { area.textContent=e.message; }
}
function renderDestinationDetails(id) {
    const area=document.getElementById("destinationDetails"); if(!area)return;
    const p=destinations.find(d=>Number(d.destination_id)===Number(id));
    if(!p){area.innerHTML='<div class="empty-state"><h1 class="h4">Destination not found</h1><a href="#destinations">Back to destinations</a></div>';return;}
    area.innerHTML=`<div class="row g-4 align-items-start"><div class="col-lg-7"><img class="detail-hero mb-4" src="${imageFor(p)}" alt="${escapeHtml(p.name)}">
      <div class="eyebrow mb-2">${escapeHtml(p.country)} · ${escapeHtml(p.category||"")}</div><h1 class="display-5 fw-bold">${escapeHtml(p.name)}</h1>
      <p class="lead muted">${escapeHtml(p.description||"")}</p></div><div class="col-lg-5"><aside class="detail-panel"><h2 class="h5 fw-bold">Trip Overview</h2>
      <p><strong>Estimated budget:</strong> ${escapeHtml(p.estimated_budget??"Not specified")}</p>
      ${currentUser?`<button class="btn ${isFavorite(p.destination_id)?"btn-outline-danger":"btn-primary"} w-100 rounded-pill" data-favorite="${p.destination_id}">${isFavorite(p.destination_id)?"♥ Remove from favorites":"♡ Save to favorites"}</button>`:'<a class="btn btn-primary w-100 rounded-pill" href="#login">Log in to save favorites</a>'}
      <div id="weatherResult" class="mt-3 small muted"></div></aside></div></div>`;
    loadDestinationWeather(p.name);
}
function renderGuides() {
    const area=document.getElementById("guideList"); if(!area)return;
    area.innerHTML=guides.map(g=>`<div class="col-md-6"><article class="guide-card"><div class="guide-icon">📚</div><div class="eyebrow mb-2">Travel Guide</div><h2 class="h4 fw-bold">${escapeHtml(g.title)}</h2><p class="muted mb-0">${escapeHtml(g.content)}</p></article></div>`).join("");
}
function renderFavorites() {
    const area=document.getElementById("favoriteList"); if(!area)return;
    const saved=favorites.map(f=>destinations.find(d=>Number(d.destination_id)===Number(f.destination_id))).filter(Boolean);
    area.innerHTML=saved.length?`<div class="row g-4">${saved.map(destinationCard).join("")}</div>`:'<div class="empty-state"><div class="empty-icon">♡</div><h2 class="h4 fw-bold mt-3">No favorite destinations yet</h2><p class="muted">Open Destinations and click the heart to save a place.</p><a class="btn btn-primary rounded-pill px-4" href="#destinations">Explore destinations</a></div>';
}
async function toggleFavorite(id) {
    try {
        const existing=favorites.find(f=>Number(f.destination_id)===Number(id));
        if(existing) await apiRequest("/favorites/"+existing.favorite_id,{method:"DELETE"});
        else await apiRequest("/favorites",{method:"POST",body:{destination_id:Number(id)}});
        await loadData(); renderRoute();
    } catch(e) { alert(e.message); }
}
function renderDashboard() {
    const area=document.getElementById("dashboardContent"); if(!area)return;
    const admin=currentUser?.role==="admin";
    const sections=admin?["users","destinations","guides","favorites","reviews","bookings"]:["favorites","reviews","bookings"];
    area.innerHTML=`<div class="row g-3 mb-4"><div class="col-md-4"><div class="feature-box"><h2 class="h5">Welcome, ${escapeHtml(currentUser.full_name)}</h2><p class="muted mb-0">Role: ${escapeHtml(currentUser.role)}</p></div></div>
    <div class="col-md-4"><div class="feature-box"><h2 class="h5">${destinations.length}</h2><p class="muted mb-0">Available destinations</p></div></div><div class="col-md-4"><div class="feature-box"><h2 class="h5">${favorites.length}</h2><p class="muted mb-0">Your favorites</p></div></div></div>
    ${sections.map(s=>`<section class="feature-box mb-4"><div class="d-flex justify-content-between align-items-center flex-wrap gap-2"><h2 class="h4 text-capitalize mb-0">${s} management</h2>${admin?`<button class="btn btn-primary btn-sm" data-add="${s}">Add ${s.slice(0,-1)}</button>`:""}</div><div class="table-responsive mt-3"><table class="table align-middle"><tbody id="table-${s}"><tr><td>Loading...</td></tr></tbody></table></div></section>`).join("")}
    ${!admin?'<p class="small muted">Regular accounts can manage only their own favorites, reviews and bookings. Contact an administrator for other changes.</p>':""}`;
    sections.forEach(s=>renderManagementTable(s,admin));
}
const idFields={users:"user_id",destinations:"destination_id",guides:"guide_id",favorites:"favorite_id",reviews:"review_id",bookings:"booking_id"};
const fieldSets={
 users:["full_name","email","password","role"], destinations:["name","country","category","description","estimated_budget"],
 guides:["author_id","title","content"], favorites:["user_id","destination_id"], reviews:["user_id","destination_id","rating","comment"],
 bookings:["user_id","destination_id","start_date","end_date","status"]
};
async function renderManagementTable(resource,admin) {
    const body=document.getElementById("table-"+resource); if(!body)return;
    try {
        const data=(await apiRequest("/"+resource)).data||[];
        body.innerHTML=data.length?data.map(row=>{
            const id=row[idFields[resource]];
            const summary=Object.entries(row).filter(([k])=>!["password_hash","created_at"].includes(k)).slice(0,5).map(([k,v])=>`<span class="me-3"><strong>${escapeHtml(k)}:</strong> ${escapeHtml(v)}</span>`).join("");
            return `<tr><td>${summary}</td><td class="text-end text-nowrap">${admin||["favorites","reviews","bookings"].includes(resource)?`<button class="btn btn-outline-primary btn-sm me-1" data-edit="${resource}" data-id="${id}">Edit</button><button class="btn btn-outline-danger btn-sm" data-delete="${resource}" data-id="${id}">Delete</button>`:"View only"}</td></tr>`;
        }).join(""):'<tr><td class="muted">No records found.</td></tr>';
    } catch(e) { body.innerHTML=`<tr><td>${escapeHtml(e.message)}</td></tr>`; }
}
async function addRecord(resource) {
    const data={};
    for(const field of fieldSets[resource]) {
        const value=prompt("Enter "+field.replaceAll("_"," ")+":");
        if(value===null)return;
        if(value!==""||field==="comment")data[field]=value;
    }
    try { await apiRequest("/"+resource,{method:"POST",body:data}); await loadData(); renderDashboard(); }
    catch(e){alert(e.message);}
}
async function editRecord(resource,id) {
    try {
        const record=(await apiRequest("/"+resource+"/"+id)).data, data={};
        for(const field of fieldSets[resource].filter(f=>f!=="password" && (currentUser?.role==="admin" || f!=="user_id"))) {
            const value=prompt("Update "+field.replaceAll("_"," ")+":",record[field]??"");
            if(value===null)return; data[field]=value;
        }
        await apiRequest("/"+resource+"/"+id,{method:"PATCH",body:data}); await loadData(); renderDashboard();
    } catch(e){alert(e.message);}
}
async function deleteRecord(resource,id) {
    if(!confirm("Delete this record?"))return;
    try { await apiRequest("/"+resource+"/"+id,{method:"DELETE"}); await loadData(); renderDashboard(); }
    catch(e){alert(e.message);}
}
function renderProfile() {
    const area=document.getElementById("profileContent"); if(!area)return;
    area.innerHTML=`<div class="feature-box"><h2 class="h4">${escapeHtml(currentUser.full_name)}</h2><p>${escapeHtml(currentUser.email)}</p><p>Role: ${escapeHtml(currentUser.role)}</p><a class="btn btn-primary rounded-pill" href="#dashboard">Open dashboard</a></div>`;
}
function renderPageContent(route) {
    if(route==="home")renderFeatured();
    if(route==="destinations")renderDestinationList();
    if(route.startsWith("destination/"))renderDestinationDetails(route.split("/")[1]);
    if(route==="guides")renderGuides();
    if(route==="favorites")renderFavorites();
    if(route==="dashboard")renderDashboard();
    if(route==="profile")renderProfile();
}
async function renderRoute() {
    const route=location.hash.slice(1)||"home";
    const protectedRoutes=["favorites","dashboard","profile"];
    if(protectedRoutes.includes(route)&&!authToken()){location.hash="#login";return;}
    if(route==="login"||route==="register") { /* public */ }
    const fileMap={home:"home.html",destinations:"destinations.html",guides:"travel-guides.html",about:"about.html",favorites:"favorites.html",login:"login.html",register:"register.html",profile:"profile.html",dashboard:"dashboard.html"};
    const key=route.startsWith("destination/")?"destination-details":route;
    const file=fileMap[key]||(route.startsWith("destination/")?"destination-details.html":null);
    const app=document.getElementById("app"); if(!file){location.hash="#home";return;}
    try {
        if(authToken()&&!currentUser){currentUser=(await apiRequest("/auth/me")).data;localStorage.setItem(USER_KEY,JSON.stringify(currentUser));}
        if(["home","destinations","guides","favorites","dashboard","profile"].includes(route) || route.startsWith("destination/")) await loadData();
        const response=await fetch("../views/"+file); if(!response.ok)throw new Error("Page could not be loaded.");
        app.innerHTML=await response.text(); updateNavigation(); renderPageContent(route);
        if(route==="login")attachLoginForm(); if(route==="register")attachRegisterForm();
        if(route==="destinations"){const s=document.getElementById("destinationSearch");if(s)s.addEventListener("input",filterDestinations);const c=document.getElementById("categoryFilter");if(c)c.addEventListener("change",filterDestinations);document.getElementById("clearFilters")?.addEventListener("click",()=>{s.value="";c.value="";filterDestinations();});}
        window.scrollTo(0,0);
    } catch(e) { app.innerHTML=`<section class="section-space"><div class="container"><div class="alert alert-warning">${escapeHtml(e.message)}</div><a href="#home">Return home</a></div></section>`; }
}
function attachLoginForm() {
    document.getElementById("loginForm")?.addEventListener("submit",async e=>{
        e.preventDefault(); const button=e.submitter || document.querySelector("#loginForm button[type='submit']");
        if (button) button.disabled=true;
        try { const result=await apiRequest("/auth/login",{method:"POST",body:{email:document.getElementById("loginEmail").value,password:document.getElementById("loginPassword").value}});
            saveSession(result.token,result.user); location.hash="#dashboard";
        } catch(err){alert(err.message);} finally{if(button)button.disabled=false;}
    });
}
function attachRegisterForm() {
    document.getElementById("registerForm")?.addEventListener("submit",async e=>{
        e.preventDefault(); const password=document.getElementById("registerPassword").value;
        if(password!==document.getElementById("registerPasswordAgain").value){alert("Passwords do not match.");return;}
        try { await apiRequest("/auth/register",{method:"POST",body:{full_name:document.getElementById("registerName").value,email:document.getElementById("registerEmail").value,password}});
            alert("Account created. Please log in."); location.hash="#login";
        } catch(err){alert(err.message);}
    });
}
document.addEventListener("click",e=>{
    const t=e.target.closest("button"); if(!t)return;
    if(t.id==="logoutButton"){clearSession();location.hash="#home";}
    if(t.dataset.favorite)toggleFavorite(t.dataset.favorite);
    if(t.dataset.add)addRecord(t.dataset.add);
    if(t.dataset.edit)editRecord(t.dataset.edit,t.dataset.id);
    if(t.dataset.delete)deleteRecord(t.dataset.delete,t.dataset.id);
});
window.addEventListener("hashchange",renderRoute);
document.addEventListener("DOMContentLoaded",()=>{const year=document.getElementById("year");if(year)year.textContent=new Date().getFullYear();updateNavigation();renderRoute();});
