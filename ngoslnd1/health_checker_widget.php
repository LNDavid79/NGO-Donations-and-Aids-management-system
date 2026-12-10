<!-- ✅ TOUMAI Friendly AI Health Checker with Tips -->
<style>
#healthChatBtn { position: fixed; bottom: 25px; right: 25px; background-color: #007b83; color: white; border: none; border-radius: 50%; width: 60px; height: 60px; cursor: pointer; font-size: 26px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); transition: background 0.3s; z-index: 1000; }
#healthChatBtn:hover { background-color: #005f63; }
#healthChatBox { display: none; flex-direction: column; position: fixed; bottom: 95px; right: 25px; width: 380px; height: 520px; background: #ffffff; border-radius: 14px; box-shadow: 0 8px 20px rgba(0,0,0,0.25); overflow: hidden; z-index: 999; display: flex; flex-direction: column; }
#healthChatHeader { background-color: #007b83; color: #fff; padding: 12px; font-weight: bold; display: flex; justify-content: space-between; align-items: center; }
#healthChatMessages { flex-grow: 1; padding: 12px; overflow-y: auto; font-size: 14px; display: flex; flex-direction: column; }
.health-message { margin-bottom: 12px; line-height: 1.5; border-radius: 8px; padding: 8px; max-width: 90%; word-wrap: break-word; }
.health-user { align-self: flex-end; background-color: #d0f0f5; color: #007b83; }
.health-bot { align-self: flex-start; background-color: #f1f1f1; color: #333; }
#healthUserInput { border: none; border-top: 1px solid #ccc; padding: 12px; width: calc(100% - 24px); outline: none; font-size: 14px; }
.deleteBtn { cursor: pointer; font-size: 12px; color: red; margin-left: 8px; }
</style>

<button id="healthChatBtn" onclick="toggleHealthChat()">🩺</button>

<div id="healthChatBox">
    <div id="healthChatHeader">
        TOUMAI Health Assistant
        <span style="cursor:pointer;" onclick="toggleHealthChat()">✖</span>
    </div>
    <div id="healthChatMessages">
        <div class="health-message health-bot">
            👋 Hi! I’m your TOUMAI Health Assistant.<br>
            Type your symptoms in your own words, and I’ll suggest possible illnesses, causes, doctor contacts, and helpful advice.  
            You can ask multiple questions and delete any of your previous messages.
        </div>
    </div>
    <input type="text" id="healthUserInput" placeholder="Describe your symptoms..." onkeypress="handleHealthKeyPress(event)">
</div>

<script>
let isHealthChatOpen = false;

// Disease database with symptoms, causes, doctor contacts, and first-aid/advice tips
const diseases = [
    {name:"Malaria", symptoms:["fever","chills","sweating","headache"], cause:"Mosquito bites", doctor:"+235 63 00 98 63", tips:"Drink plenty of fluids, rest, and see a doctor immediately."},
    {name:"Typhoid Fever", symptoms:["fever","abdominal pain","headache","loss of appetite"], cause:"Contaminated food or water", doctor:"+235 66 47 84 98", tips:"Stay hydrated, avoid fatty foods, and consult a doctor."},
    {name:"Cholera", symptoms:["diarrhea","vomiting","abdominal pain"], cause:"Contaminated water", doctor:"+235 60 21 45 32", tips:"Drink ORS (oral rehydration solution) and seek immediate medical care."},
    {name:"Diarrheal Diseases", symptoms:["diarrhea","vomiting","weak","tired"], cause:"Unsafe water and poor hygiene", doctor:"+235 60 21 45 32", tips:"Maintain hydration and consult a health worker."},
    {name:"Pneumonia", symptoms:["cough","difficulty breathing","fever","weak","tired"], cause:"Bacterial or viral infection", doctor:"+235 64 11 22 55", tips:"Rest, stay hydrated, and visit a doctor for antibiotics if needed."},
    {name:"Tuberculosis (TB)", symptoms:["cough","difficulty breathing","fever","weak","tired"], cause:"Airborne bacteria", doctor:"+235 64 11 22 55", tips:"Get medical treatment immediately. Avoid close contact with others."},
    {name:"Malnutrition-related Illnesses", symptoms:["weak","tired","loss of appetite"], cause:"Insufficient food intake", doctor:"+235 62 77 44 88", tips:"Eat nutrient-rich foods and consult a nutritionist."},
    {name:"Skin Infections", symptoms:["rash"], cause:"Poor hygiene and overcrowding", doctor:"+235 61 33 99 11", tips:"Keep the area clean and see a doctor if infection spreads."},
    {name:"Hepatitis A & E", symptoms:["jaundice","abdominal pain","weak","tired"], cause:"Contaminated water or food", doctor:"+235 66 77 88 99", tips:"Avoid contaminated food/water and visit a doctor immediately."},
    {name:"Measles", symptoms:["rash","fever","cough"], cause:"Measles virus", doctor:"+235 65 44 22 33", tips:"Ensure vaccination if possible and seek medical attention."},
    {name:"Eye Infections", symptoms:["red eyes","itchy eyes"], cause:"Bacteria, dust, poor sanitation", doctor:"+235 63 88 77 66", tips:"Avoid touching eyes and visit an eye clinic if irritation persists."},
    {name:"Respiratory Viral Infections", symptoms:["fever","cough"], cause:"Airborne viruses", doctor:"+235 64 12 34 56", tips:"Rest, drink fluids, and consult a doctor if symptoms worsen."},
    {name:"Urinary Tract Infections (UTIs)", symptoms:["pain when urinating"], cause:"Poor hygiene or contaminated water", doctor:"+235 62 33 55 77", tips:"Drink plenty of water and visit a healthcare provider."},
    {name:"Food Poisoning", symptoms:["vomiting","diarrhea","abdominal pain"], cause:"Contaminated food", doctor:"+235 60 99 88 77", tips:"Stay hydrated and see a doctor if severe."},
    {name:"Ear Infections", symptoms:["ear pain","ear discharge"], cause:"Bacterial or fungal infection", doctor:"+235 61 44 55 66", tips:"Keep ears dry and consult a doctor for treatment."}
];

// Toggle chat
function toggleHealthChat() {
    const box = document.getElementById('healthChatBox');
    isHealthChatOpen = !isHealthChatOpen;
    box.style.display = isHealthChatOpen ? 'flex' : 'none';
}

// Display message
function addHealthMessage(msg, sender, allowDelete=false) {
    const chat = document.getElementById('healthChatMessages');
    const div = document.createElement('div');
    div.className = `health-message health-${sender}`;
    div.textContent = msg;

    // delete button for user messages
    if(allowDelete && sender === 'user'){
        const deleteBtn = document.createElement('span');
        deleteBtn.className = 'deleteBtn';
        deleteBtn.textContent = '🗑';
        deleteBtn.onclick = () => div.remove();
        div.appendChild(deleteBtn);
    }

    chat.appendChild(div);
    chat.scrollTop = chat.scrollHeight;
}

// Handle user input
function handleHealthKeyPress(e) {
    if (e.key === 'Enter') {
        const input = document.getElementById('healthUserInput');
        const text = input.value.trim().toLowerCase();
        if(!text) return;
        addHealthMessage(text, 'user', true);
        input.value = '';
        analyzeSymptoms(text);
    }
}

// Analyze symptoms
function analyzeSymptoms(userText) {
    const matchedDiseases = [];

    diseases.forEach(d => {
        const matches = d.symptoms.filter(sym => userText.includes(sym));
        if(matches.length > 0) matchedDiseases.push({disease:d, matchCount:matches.length});
    });

    if(matchedDiseases.length > 0){
        matchedDiseases.sort((a,b) => b.matchCount - a.matchCount);
        const top3 = matchedDiseases.slice(0,3); // top 3 likely diseases

        top3.forEach(md => {
            addHealthMessage(`🤖 Possible Illness: *${md.disease.name}*\nCause: ${md.disease.cause}\nKey Symptoms: ${md.disease.symptoms.join(', ')}\nDoctor Contact: ${md.disease.doctor}\nAdvice: ${md.disease.tips}`, 'bot');
        });
    } else {
        addHealthMessage("🤖 Sorry, I couldn't identify your illness. Please visit the nearest TOUMAI health camp for proper diagnosis.", 'bot');
    }
}
</script>
