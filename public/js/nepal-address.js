/**
 * Shikshara — Nepal Address Data
 * Provinces, Districts, and Municipalities for Nepal
 */
window.NepalAddress = {
    provinces: [
        { id: 1, name: "Koshi Province" },
        { id: 2, name: "Madhesh Province" },
        { id: 3, name: "Bagmati Province" },
        { id: 4, name: "Gandaki Province" },
        { id: 5, name: "Lumbini Province" },
        { id: 6, name: "Karnali Province" },
        { id: 7, name: "Sudurpashchim Province" }
    ],

    districts: {
        1: ["Taplejung", "Panchthar", "Ilam", "Jhapa", "Morang", "Sunsari", "Dhankuta", "Terhathum", "Sankhuwasabha", "Bhojpur", "Solukhumbu", "Okhaldhunga", "Khotang", "Udayapur"],
        2: ["Saptari", "Siraha", "Dhanusha", "Mahottari", "Sarlahi", "Rautahat", "Bara", "Parsa"],
        3: ["Sindhupalchok", "Dolakha", "Ramechhap", "Sindhuli", "Kavrepalanchok", "Bhaktapur", "Kathmandu", "Lalitpur", "Nuwakot", "Rasuwa", "Dhading", "Makwanpur", "Chitwan"],
        4: ["Gorkha", "Manang", "Mustang", "Myagdi", "Kaski", "Lamjung", "Tanahun", "Nawalpur", "Syangja", "Parbat", "Baglung"],
        5: ["Arghakhanchi", "Gulmi", "Palpa", "Rupandehi", "Kapilvastu", "Nawalparasi West", "Pyuthan", "Rolpa", "Eastern Rukum", "Dang", "Banke", "Bardiya"],
        6: ["Dolpa", "Humla", "Jumla", "Kalikot", "Mugu", "Surkhet", "Dailekh", "Jajarkot", "Western Rukum", "Salyan"],
        7: ["Bajura", "Bajhang", "Achham", "Doti", "Kailali", "Kanchanpur", "Dadeldhura", "Baitadi", "Darchula"]
    },

    municipalities: {
        // ── Koshi Province ────────────────────────────────────────────────
        "Taplejung": ["Phungling Municipality", "Aathrai Rural Municipality", "Meringden Rural Municipality", "Mikwakhola Rural Municipality", "Pathibhara Yangwarak Rural Municipality", "Phaktanglung Rural Municipality", "Sidingba Rural Municipality", "Sirijangha Rural Municipality", "Yangwarak Rural Municipality"],
        "Panchthar": ["Phidim Municipality", "Falelung Rural Municipality", "Hilihang Rural Municipality", "Kummayak Rural Municipality", "Miklajung Rural Municipality", "Phungling Rural Municipality", "Tumbewa Rural Municipality", "Yangwarak Rural Municipality"],
        "Ilam": ["Ilam Municipality", "Maijogmai Municipality", "Suryodaya Municipality", "Chulachuli Rural Municipality", "Deumai Municipality", "Fakphokthum Rural Municipality", "Mai Municipality", "Mangsebung Rural Municipality", "Rong Rural Municipality", "Sandakpur Rural Municipality"],
        "Jhapa": ["Mechinagar Municipality", "Bhadrapur Municipality", "Birtamod Municipality", "Damak Municipality", "Kankai Municipality", "Shivasataxi Municipality", "Gaurigunj Municipality", "Arjundhara Municipality", "Haldibari Rural Municipality", "Surunga Rural Municipality", "Buddhashanti Rural Municipality", "Jhapa Rural Municipality", "Barhadashi Rural Municipality", "Kachankawal Rural Municipality", "Kamal Rural Municipality", "Kankarbhitta Rural Municipality"],
        "Morang": ["Biratnagar Metropolitan City", "Urlabari Municipality", "Rangeli Municipality", "Sundarharaicha Municipality", "Letang Municipality", "Pathari-Shanischare Municipality", "Ratuwamai Municipality", "Budhiganga Municipality", "Gramthan Rural Municipality", "Jahada Rural Municipality", "Kerabari Rural Municipality", "Miklajung Rural Municipality", "Sunawarshi Rural Municipality", "Belbari Municipality"],
        "Sunsari": ["Inaruwa Municipality", "Dharan Sub-Metropolitan City", "Itahari Sub-Metropolitan City", "Barahakshetra Municipality", "Ramdhuni Municipality", "Duhabi Municipality", "Koshi Rural Municipality", "Harinagara Rural Municipality", "Bhokraha Narsingh Rural Municipality", "Gadhi Rural Municipality", "Pratappur Rural Municipality"],
        "Dhankuta": ["Dhankuta Municipality", "Pakhribas Municipality", "Sangurigadhi Rural Municipality", "Chhathar Jorpati Rural Municipality", "Mahalaxmi Rural Municipality", "Shahidbhumi Rural Municipality"],
        "Terhathum": ["Myanglung Municipality", "Aathrai Tribeni Rural Municipality", "Chhathar Rural Municipality", "Fehling Rural Municipality", "Phedap Rural Municipality"],
        "Sankhuwasabha": ["Chainpur Municipality", "Dharmadevi Municipality", "Khandbari Municipality", "Madi Municipality", "Panchkhapan Municipality", "Bhotkhola Rural Municipality", "Chichila Rural Municipality", "Makalu Rural Municipality", "Sabhapokhari Rural Municipality"],
        "Bhojpur": ["Bhojpur Municipality", "Shadananda Municipality", "Arun Rural Municipality", "Hatuwagadhi Rural Municipality", "Pauwadungma Rural Municipality", "Ramprasad Rai Rural Municipality", "Salpasilichho Rural Municipality", "Tyamkemaiyung Rural Municipality"],
        "Solukhumbu": ["Solu Dudhkunda Municipality", "Necha Salyan Rural Municipality", "Sotang Rural Municipality", "Thulung Dudhkoshi Rural Municipality", "Khumbu Pasanglhamu Rural Municipality", "Likhupike Rural Municipality", "Mahakulung Rural Municipality", "Mapya Dudhkoshi Rural Municipality"],
        "Okhaldhunga": ["Siddhicharan Municipality", "Champadevi Rural Municipality", "Chisankhugadhi Rural Municipality", "Khijidemba Rural Municipality", "Likhu Rural Municipality", "Manebhanjyang Rural Municipality", "Molung Rural Municipality", "Sunkoshi Rural Municipality"],
        "Khotang": ["Diktel Rupakot Majhuwagadhi Municipality", "Halesi Tuwachung Municipality", "Khotehang Rural Municipality", "Ainselukharka Rural Municipality", "Barahapokhari Rural Municipality", "Diprung Chuichumma Rural Municipality", "Jantedhunga Rural Municipality", "Kepilasgadhi Rural Municipality", "Sakela Rural Municipality"],
        "Udayapur": ["Triyuga Municipality", "Belaka Municipality", "Udayapurgadhi Rural Municipality", "Katari Municipality", "Chaudandigadhi Municipality", "Rautamai Rural Municipality", "Sunkoshi Rural Municipality", "Tapli Rural Municipality"],

        // ── Madhesh Province ──────────────────────────────────────────────
        "Saptari": ["Rajbiraj Municipality", "Kanchanrup Municipality", "Saptakoshi Municipality", "Shambhunath Municipality", "Surunga Municipality", "Hanumannagar Kankalini Municipality", "Bodebarsain Municipality", "Balan Bihul Rural Municipality", "Bishnupur Rural Municipality", "Chhinnamasta Rural Municipality", "Dakneshwori Rural Municipality", "Mahadeva Rural Municipality", "Rajgadh Rural Municipality", "Rupani Rural Municipality", "Tilathi Koiladi Municipality"],
        "Siraha": ["Siraha Municipality", "Lahan Municipality", "Dhangadhimai Municipality", "Golbazar Municipality", "Karjanha Municipality", "Mirchaiya Municipality", "Kalyanpur Municipality", "Sukhipur Municipality", "Aurahi Rural Municipality", "Bariyarpatti Rural Municipality", "Bhagwanpur Rural Municipality", "Bishnupur Rural Municipality", "Bokaha Rural Municipality", "Naraha Rural Municipality", "Nawarajpur Rural Municipality", "Sakhuwanankarkatti Rural Municipality"],
        "Dhanusha": ["Janakpur Sub-Metropolitan City", "Dhanusha Rural Municipality", "Ganeshman Charnath Municipality", "Hansapur Municipality", "Mithila Municipality", "Mithila Bihari Municipality", "Nagarain Municipality", "Sahidnagar Municipality", "Sabaila Municipality", "Aurahi Rural Municipality", "Bateshwar Rural Municipality", "Bideha Rural Municipality", "Dhanauji Rural Municipality", "Janaknandini Rural Municipality", "Lakshminiya Rural Municipality", "Mukhiyapatti Musaharmiya Rural Municipality", "Shankarpur Rural Municipality", "Shuvalaya Rural Municipality", "Triveni Rural Municipality"],
        "Mahottari": ["Jaleshwar Municipality", "Bardibas Municipality", "Gaushala Municipality", "Loharpatti Municipality", "Manara Siswa Municipality", "Matihani Municipality", "Pipra Municipality", "Ramgopalpur Municipality", "Samsi Municipality", "Sonama Municipality", "Aurahi Rural Municipality", "Balwa Rural Municipality", "Bhangaha Municipality", "Ekdanra Rural Municipality", "Mahottari Rural Municipality", "Mahuli Rural Municipality", "Matihani Municipality"],
        "Sarlahi": ["Malangwa Municipality", "Barahathawa Municipality", "Bishnu Municipality", "Chakraghatta Rural Municipality", "Haripurwa Municipality", "Haripur Municipality", "Ishworpur Municipality", "Kabilasi Municipality", "Lalbandi Municipality", "Ramnagar Rural Municipality", "Bagmati Rural Municipality", "Balara Municipality", "Bramhapuri Rural Municipality", "Chandranagar Rural Municipality", "Dhankaul Rural Municipality", "Gosar Deumai Rural Municipality", "Godaita Municipality", "Harion Municipality", "Haripur Municipality"],
        "Rautahat": ["Gaur Municipality", "Baudhimai Municipality", "Brindaban Municipality", "Chandrapur Municipality", "Dewahi Gonahi Municipality", "Garuda Municipality", "Gadhimai Municipality", "Gujara Rural Municipality", "Ishanath Municipality", "Katahariya Municipality", "Madhav Narayan Municipality", "Maulapur Municipality", "Paroha Municipality", "Pheta Rural Municipality", "Phatuwa Bijayapur Municipality", "Rajpur Municipality", "Rajdevi Municipality", "Shivapur Municipality", "Yamunamai Municipality"],
        "Bara": ["Kalaiya Sub-Metropolitan City", "Jitpur Simara Sub-Metropolitan City", "Kolhabi Municipality", "Nijgadh Municipality", "Pacharauta Municipality", "Pheta Rural Municipality", "Mahagadhimai Municipality", "Devtal Municipality", "Adarsha Kotwal Rural Municipality", "Bara Rural Municipality", "Bishrampur Rural Municipality", "Kaudena Rural Municipality", "Prasauni Rural Municipality", "Simraungadh Municipality", "Suwarna Municipality"],
        "Parsa": ["Birgunj Metropolitan City", "Bahudaramai Municipality", "Chhipaharmai Municipality", "Jagarnathpur Municipality", "Kalikamai Municipality", "Pakaha Mainpur Municipality", "Parsagadhi Municipality", "Paterwa Sugauli Municipality", "Pokhariya Municipality", "Bindabasini Rural Municipality", "Dhobini Rural Municipality", "Jirabhawani Rural Municipality", "Paterwasugauli Municipality", "Sakhuwa Prasauni Municipality", "Thori Rural Municipality"],

        // ── Bagmati Province ──────────────────────────────────────────────
        "Kathmandu": ["Kathmandu Metropolitan City", "Kirtipur Municipality", "Budhanilkantha Municipality", "Gokarneshwar Municipality", "Nagarjun Municipality", "Tokha Municipality", "Tarakeshwar Municipality", "Shankharapur Municipality", "Kageshwori-Manohara Municipality", "Dakshinkali Municipality", "Chandragiri Municipality"],
        "Lalitpur": ["Lalitpur Metropolitan City", "Mahalaxmi Municipality", "Godawari Municipality", "Bagmati Municipality", "Konjyosom Rural Municipality"],
        "Bhaktapur": ["Bhaktapur Municipality", "Madhyapur Thimi Municipality", "Suryabinayak Municipality", "Changunarayan Municipality"],
        "Kavrepalanchok": ["Banepa Municipality", "Dhulikhel Municipality", "Mandan Deupur Municipality", "Namobuddha Municipality", "Panauti Municipality", "Panchkhal Municipality", "Khanikhola Rural Municipality", "Bhumlu Rural Municipality", "Chaurideurali Rural Municipality", "Mahabharat Rural Municipality", "Roshi Rural Municipality", "Temal Rural Municipality", "Bethanchok Rural Municipality"],
        "Sindhupalchok": ["Chautara Sangachokgadhi Municipality", "Bahrabise Municipality", "Melamchi Municipality", "Barhabise Municipality", "Bhotekoshi Rural Municipality", "Helambu Rural Municipality", "Indrawati Rural Municipality", "Jugal Rural Municipality", "Lisankhu Pakhar Rural Municipality", "Panchpokhari Thangpal Rural Municipality", "Sunkoshi Rural Municipality", "Tripurasundari Rural Municipality"],
        "Dolakha": ["Charikot Municipality", "Bhimeshwor Municipality", "Jiri Municipality", "Kalinchowk Rural Municipality", "Bigu Rural Municipality", "Baiteshwar Rural Municipality", "Gaurishankar Rural Municipality", "Shailungeshwar Rural Municipality", "Tamakoshi Rural Municipality", "Vedpu Rural Municipality"],
        "Ramechhap": ["Manthali Municipality", "Ramechhap Municipality", "Sunapati Rural Municipality", "Umakunda Rural Municipality", "Khandadevi Rural Municipality", "Doramba Rural Municipality", "Gokulganga Rural Municipality", "Likhu Tamakoshi Rural Municipality"],
        "Sindhuli": ["Kamalamai Municipality", "Dudhauli Municipality", "Golanjor Rural Municipality", "Ghyanglekh Rural Municipality", "Hariharpurgadhi Rural Municipality", "Marin Rural Municipality", "Phikkal Rural Municipality", "Sunkoshi Rural Municipality", "Tinpatan Rural Municipality"],
        "Nuwakot": ["Bidur Municipality", "Belkotgadhi Municipality", "Kakani Rural Municipality", "Kispang Rural Municipality", "Likhu Rural Municipality", "Myagang Rural Municipality", "Panchakanya Rural Municipality", "Shivapuri Rural Municipality", "Suryagadhi Rural Municipality", "Tadi Rural Municipality", "Tarkeshwar Rural Municipality"],
        "Rasuwa": ["Kalika Rural Municipality", "Gosaikunda Rural Municipality", "Naukunda Rural Municipality", "Parbatikund Rural Municipality", "Uttargaya Rural Municipality"],
        "Dhading": ["Nilkantha Municipality", "Benighat Rorang Rural Municipality", "Dhunibesi Municipality", "Galchi Rural Municipality", "Gangajamuna Rural Municipality", "Gajuri Rural Municipality", "Jwalamukhi Rural Municipality", "Khaniyabas Rural Municipality", "Netrawati Dabjong Rural Municipality", "Rubi Valley Rural Municipality", "Siddhalek Rural Municipality", "Thakre Rural Municipality", "Tripurasundari Municipality"],
        "Makwanpur": ["Hetauda Sub-Metropolitan City", "Bagmati Rural Municipality", "Bakaiya Rural Municipality", "Bhimphedi Rural Municipality", "Chitlang Rural Municipality", "Indrasarowar Rural Municipality", "Kailash Rural Municipality", "Makwanpurgadhi Rural Municipality", "Manahari Rural Municipality", "Raksirang Rural Municipality", "Thaha Municipality"],
        "Chitwan": ["Bharatpur Metropolitan City", "Ratnanagar Municipality", "Khairhani Municipality", "Madi Municipality", "Kalika Municipality", "Ichchhakamana Rural Municipality", "Rapti Rural Municipality"],

        // ── Gandaki Province ──────────────────────────────────────────────
        "Kaski": ["Pokhara Metropolitan City", "Annapurna Rural Municipality", "Machhapuchchhre Rural Municipality", "Madi Rural Municipality", "Rupa Rural Municipality"],
        "Gorkha": ["Gorkha Municipality", "Arughat Rural Municipality", "Aarughat Rural Municipality", "Bhimsen Thapa Rural Municipality", "Barpak-Sulikot Rural Municipality", "Chum Nubri Rural Municipality", "Dharche Rural Municipality", "Gandaki Rural Municipality", "Palungtar Municipality", "Sahid Lakhan Rural Municipality", "Siranchowk Rural Municipality", "Sulikot Rural Municipality", "Tsum Nubri Rural Municipality"],
        "Lamjung": ["Besisahar Municipality", "Sundarbazar Municipality", "Dordi Rural Municipality", "Dudhpokhari Rural Municipality", "Kwholasothar Rural Municipality", "Marsyangdi Rural Municipality", "Madhya Nepal Municipality", "Rainas Municipality"],
        "Tanahun": ["Bhanu Municipality", "Byas Municipality", "Damauli Municipality", "Ghiring Rural Municipality", "Myagde Rural Municipality", "Rhishing Rural Municipality", "Shuklagandaki Municipality", "Surket Rural Municipality", "Vishnu Rural Municipality"],
        "Syangja": ["Bhirkot Municipality", "Galyang Municipality", "Harinas Rural Municipality", "Kaligandaki Rural Municipality", "Phedikhola Rural Municipality", "Putalibazar Municipality", "Waling Municipality", "Arjunchaupari Rural Municipality", "Aandhikhola Rural Municipality"],
        "Parbat": ["Kushma Municipality", "Phalewas Municipality", "Bihadi Rural Municipality", "Dhurkot Rural Municipality", "Jaljala Rural Municipality", "Mahashila Rural Municipality", "Modi Rural Municipality", "Painyu Rural Municipality"],
        "Baglung": ["Baglung Municipality", "Dhorpatan Municipality", "Bareng Rural Municipality", "Badigad Rural Municipality", "Galkot Municipality", "Jaimuni Municipality", "Kanthekhola Rural Municipality", "Nisikhola Rural Municipality", "Taman Khola Rural Municipality", "Tara Hill Rural Municipality"],
        "Nawalpur": ["Kawasoti Municipality", "Bulingtar Rural Municipality", "Devchuli Municipality", "Gaindakot Municipality", "Hupsekot Municipality", "Madhyabindu Municipality", "Palhinandan Rural Municipality", "Binayi Tribeni Rural Municipality"],
        "Manang": ["Chame Rural Municipality", "Manang Ngisyang Rural Municipality", "Narche Rural Municipality", "Nasong Rural Municipality"],
        "Mustang": ["Lomanthang Rural Municipality", "Lo-Ghekar Damodarkunda Rural Municipality", "Thasang Rural Municipality", "Varagung Muktichhetra Rural Municipality", "Gharapjhong Rural Municipality"],
        "Myagdi": ["Beni Municipality", "Annapurna Rural Municipality", "Dhawalagiri Rural Municipality", "Mangala Rural Municipality", "Malika Rural Municipality", "Raghuganga Rural Municipality"],

        // ── Lumbini Province ──────────────────────────────────────────────
        "Rupandehi": ["Bhairahawa (Siddhartha Nagar) Sub-Metropolitan City", "Butwal Sub-Metropolitan City", "Devdaha Municipality", "Lumbini Sanskritik Municipality", "Marchawari Municipality", "Omsatiya Municipality", "Rohini Municipality", "Sainamaina Municipality", "Siyari Municipality", "Sudhdhodhan Municipality", "Tilottama Municipality", "Gaidahawa Rural Municipality", "Kotahimai Rural Municipality", "Kanchan Rural Municipality", "Mayadevi Rural Municipality", "Millaha Rural Municipality", "Sammarimai Rural Municipality"],
        "Kapilvastu": ["Kapilvastu Municipality", "Banganga Municipality", "Buddhabhumi Municipality", "Krishnanagar Municipality", "Maharajgunj Municipality", "Shivaraj Municipality", "Yashodhara Rural Municipality", "Bijaynagar Rural Municipality", "Malarani Rural Municipality", "Suddhodhan Rural Municipality"],
        "Dang": ["Tulsipur Sub-Metropolitan City", "Ghorahi Sub-Metropolitan City", "Lamahi Municipality", "Banglachuli Rural Municipality", "Babai Rural Municipality", "Dangisharan Rural Municipality", "Gadhawa Rural Municipality", "Rapti Rural Municipality", "Rajpur Rural Municipality", "Shantinagar Rural Municipality"],
        "Banke": ["Nepalgunj Sub-Metropolitan City", "Kohalpur Municipality", "Baijanath Rural Municipality", "Duduwa Rural Municipality", "Janaki Rural Municipality", "Khajura Rural Municipality", "Narainapur Rural Municipality", "Raptisonari Rural Municipality"],
        "Bardiya": ["Gulariya Municipality", "Badhaiyatal Rural Municipality", "Bansgadhi Municipality", "Barbardiya Municipality", "Bansagadhi Municipality", "Geruwa Rural Municipality", "Madhuwan Municipality", "Rajapur Municipality", "Thakurbaba Municipality"],
        "Palpa": ["Tansen Municipality", "Rampur Municipality", "Bagnaskali Rural Municipality", "Mathagadhi Rural Municipality", "Nisdi Rural Municipality", "Palikhanda Rural Municipality", "Rainadevi Chhahara Rural Municipality", "Ribdikot Rural Municipality", "Rirdikot Rural Municipality", "Tinau Rural Municipality"],
        "Arghakhanchi": ["Sandhikharka Municipality", "Sitganga Municipality", "Bhumekasthan Municipality", "Chhatradev Rural Municipality", "Malarani Rural Municipality", "Panini Rural Municipality", "Shitalpur Rural Municipality"],
        "Gulmi": ["Resunga Municipality", "Musikot Municipality", "Chandrakot Rural Municipality", "Chatrakot Rural Municipality", "Dhurkot Rural Municipality", "Gulmi Darbar Rural Municipality", "Isma Rural Municipality", "Kaligandaki Rural Municipality", "Madane Rural Municipality", "Malika Rural Municipality", "Ruru Rural Municipality", "Satyawati Rural Municipality"],
        "Nawalparasi West": ["Sunwal Municipality", "Pratappur Rural Municipality", "Palhi Nandan Rural Municipality", "Bardaghat Municipality", "Ramgram Municipality", "Susta Rural Municipality"],
        "Pyuthan": ["Pyuthan Municipality", "Swargadwari Municipality", "Gaumukhi Rural Municipality", "Jhimruk Rural Municipality", "Mallarani Rural Municipality", "Mandavi Rural Municipality", "Naubahini Rural Municipality", "Sarumarani Rural Municipality"],
        "Rolpa": ["Rolpa Municipality", "Lungri Rural Municipality", "Madi Rural Municipality", "Pariwartan Rural Municipality", "Runtigadhi Rural Municipality", "Sunchhahari Rural Municipality", "Suwarnabati Rural Municipality", "Thabang Rural Municipality", "Triveni Rural Municipality"],
        "Eastern Rukum": ["Bhume Rural Municipality", "Putha Uttarganga Rural Municipality", "Sisne Rural Municipality"],

        // ── Karnali Province ──────────────────────────────────────────────
        "Surkhet": ["Birendranagar Municipality", "Bheriganga Municipality", "Panchapuri Municipality", "Barakatap Rural Municipality", "Chingad Rural Municipality", "Gurbhakot Municipality", "Kalimati Rural Municipality", "Kunathari Rural Municipality", "Lekbesi Municipality", "Simta Rural Municipality"],
        "Dailekh": ["Narayan Municipality", "Chamunda Bindrasaini Municipality", "Aathabis Municipality", "Bhairabi Rural Municipality", "Bhagawatimai Rural Municipality", "Gurans Rural Municipality", "Mahabu Rural Municipality", "Naumule Rural Municipality", "Dungeshwar Rural Municipality", "Thantikandh Rural Municipality"],
        "Jajarkot": ["Bheri Municipality", "Chandannath Municipality", "Barekot Rural Municipality", "Chhedagad Municipality", "Junichande Rural Municipality", "Kuse Rural Municipality", "Nalgad Municipality", "Shiwalaya Rural Municipality", "Tribeni Rural Municipality"],
        "Salyan": ["Sharada Municipality", "Bangad Kupinde Municipality", "Bagchaur Municipality", "Chatreshwari Rural Municipality", "Darma Rural Municipality", "Dhorchaur Rural Municipality", "Kapurkot Rural Municipality", "Kumakh Rural Municipality", "Siddha Kumakh Rural Municipality", "Tribeni Rural Municipality"],
        "Dolpa": ["Thuli Bheri Municipality", "Dolpo Buddha Rural Municipality", "Jagadulla Rural Municipality", "Kaike Rural Municipality", "Mudkechula Rural Municipality", "She Phoksundo Rural Municipality", "Tripurasundari Municipality", "Chharka Tangsong Rural Municipality"],
        "Humla": ["Simkot Rural Municipality", "Adanchuli Rural Municipality", "Chankheli Rural Municipality", "Kharpunath Rural Municipality", "Namkha Rural Municipality", "Sarkegad Rural Municipality", "Tanjakot Rural Municipality"],
        "Jumla": ["Chandannath Municipality", "Hima Rural Municipality", "Kanakasundari Rural Municipality", "Khadachakra Rural Municipality", "Patarasi Rural Municipality", "Sinja Rural Municipality", "Tatopani Rural Municipality", "Tila Rural Municipality"],
        "Kalikot": ["Tilagufa Municipality", "Khandachakra Municipality", "Mahawai Rural Municipality", "Naraharinath Rural Municipality", "Pachaljharana Rural Municipality", "Palata Rural Municipality", "Raskot Municipality", "Sanni Triveni Rural Municipality", "Shubha Kalika Rural Municipality"],
        "Mugu": ["Chhayanath Rara Municipality", "Khatyad Rural Municipality", "Mugum Karmarong Rural Municipality", "Soru Rural Municipality"],
        "Western Rukum": ["Musikot Municipality", "Aathbiskot Municipality", "Banfikot Rural Municipality", "Chaurjahari Municipality", "Putha Uttarganga Rural Municipality", "Sanibheri Rural Municipality"],

        // ── Sudurpashchim Province ─────────────────────────────────────────
        "Kailali": ["Dhangadhi Sub-Metropolitan City", "Tikapur Municipality", "Bhajani Municipality", "Ghodaghodi Municipality", "Joshipur Rural Municipality", "Kailari Rural Municipality", "Bardagoriya Rural Municipality", "Chure Rural Municipality", "Dododhara-Chandani Municipality", "Gauriganga Municipality", "Godawari Municipality", "Janaki Rural Municipality", "Lamki Chuha Municipality", "Mohanyal Rural Municipality", "Narayanpur Rural Municipality"],
        "Kanchanpur": ["Mahendranagar Municipality", "Bedkot Municipality", "Belauri Municipality", "Bhimdatta Municipality", "Krishnapur Municipality", "Punarbas Municipality", "Shuklaphanta Municipality", "Laljhadi Rural Municipality"],
        "Doti": ["Dipayal Silgadhi Municipality", "Bogatan Fudichaur Rural Municipality", "K.I. Singh Rural Municipality", "Purbichauki Rural Municipality", "Sayal Rural Municipality", "Shikhar Municipality", "Adharsha Rural Municipality", "Badikedar Rural Municipality", "Jorayal Rural Municipality"],
        "Achham": ["Mangalsen Municipality", "Bannigadhi Jayagadh Rural Municipality", "Chaurpati Rural Municipality", "Dhakari Rural Municipality", "Kamalbazar Municipality", "Mellekh Rural Municipality", "Panchadewal Binayak Municipality", "Ramaroshan Rural Municipality", "Sanphebagar Municipality", "Turmakhand Rural Municipality"],
        "Bajura": ["Badimalika Municipality", "Budhiganga Municipality", "Budinanda Municipality", "Chhededaha Rural Municipality", "Gaumul Rural Municipality", "Himali Rural Municipality", "Jagannath Rural Municipality", "Pandusain Rural Municipality", "Swami Kartik Khapar Rural Municipality", "Triveni Rural Municipality"],
        "Bajhang": ["Bungal Municipality", "Chhabis Pathibhera Rural Municipality", "Chhapali Rural Municipality", "Durgathali Rural Municipality", "Jayaprithvi Municipality", "Kedarsyu Rural Municipality", "Khaptad Chhanna Rural Municipality", "Masta Rural Municipality", "Surma Rural Municipality", "Talkot Rural Municipality", "Thalara Rural Municipality"],
        "Dadeldhura": ["Amargadhi Municipality", "Aalital Rural Municipality", "Ajayameru Rural Municipality", "Bhageshwar Rural Municipality", "Ganyapadhura Rural Municipality", "Nawadurga Rural Municipality", "Parashuram Municipality"],
        "Baitadi": ["Dasharathchand Municipality", "Dogdakedar Rural Municipality", "Dilasaini Rural Municipality", "Melauli Municipality", "Patan Municipality", "Purchaudi Municipality", "Shivanath Rural Municipality", "Sigas Rural Municipality", "Surnaya Rural Municipality"],
        "Darchula": ["Darchula Municipality", "Apihimal Rural Municipality", "Byash Rural Municipality", "Duhun Rural Municipality", "Lekam Rural Municipality", "Mahakali Municipality", "Marma Rural Municipality", "Naugad Rural Municipality"],

        // ── Fallback ──────────────────────────────────────────────────────
        "default": ["Municipality 1", "Municipality 2", "Municipality 3"]
    },

    getDistricts: function (provinceId) {
        return this.districts[provinceId] || [];
    },

    getMunicipalities: function (districtName) {
        return this.municipalities[districtName] || this.municipalities['default'];
    }
};

/**
 * Initialize cascading Nepal address dropdowns.
 * @param {string} prefix  - e.g. 'perm' or 'temp'
 * @param {object} [saved] - optional saved values: { province, district, municipality, address }
 */
window.initNepalDropdowns = function (prefix, saved) {
    const provSel = document.getElementById(prefix + '_province');
    const distSel = document.getElementById(prefix + '_district');
    const munSel  = document.getElementById(prefix + '_municipality');

    if (!provSel || !distSel || !munSel) return;

    // Populate provinces
    NepalAddress.provinces.forEach(function (p) {
        const opt = document.createElement('option');
        opt.value = p.name;
        opt.textContent = p.name;
        if (saved && saved.province === p.name) opt.selected = true;
        provSel.appendChild(opt);
    });

    // Restore saved district options if province was already selected
    if (saved && saved.province) {
        const provId = NepalAddress.provinces.find(function (p) { return p.name === saved.province; })?.id;
        if (provId) {
            NepalAddress.getDistricts(provId).forEach(function (d) {
                const opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                if (saved.district === d) opt.selected = true;
                distSel.appendChild(opt);
            });
        }
        if (saved.district) {
            NepalAddress.getMunicipalities(saved.district).forEach(function (m) {
                const opt = document.createElement('option');
                opt.value = m;
                opt.textContent = m;
                if (saved.municipality === m) opt.selected = true;
                munSel.appendChild(opt);
            });
        }
    }

    provSel.addEventListener('change', function () {
        const prov   = NepalAddress.provinces.find(function (p) { return p.name === this.value; }, this);
        const provId = prov ? prov.id : null;

        distSel.innerHTML = '<option value="">Select District</option>';
        munSel.innerHTML  = '<option value="">Select Municipality</option>';

        if (!provId) return;

        NepalAddress.getDistricts(provId).forEach(function (d) {
            distSel.innerHTML += '<option value="' + d + '">' + d + '</option>';
        });
    });

    distSel.addEventListener('change', function () {
        munSel.innerHTML = '<option value="">Select Municipality</option>';
        NepalAddress.getMunicipalities(this.value).forEach(function (m) {
            munSel.innerHTML += '<option value="' + m + '">' + m + '</option>';
        });
    });
};
