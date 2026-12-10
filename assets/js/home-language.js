(() => {
  "use strict";

  const storageKey = "daguitan-home-language";
  const selectors = Array.from(document.querySelectorAll("[data-home-language-select]"));
  const pickers = Array.from(document.querySelectorAll("[data-home-language-picker]"));
  const topbar = document.getElementById("topbar");
  let status = document.querySelector("[data-home-language-status]");
  if (!selectors.length) return;
  if (!status) {
    status = document.createElement("span");
    status.className = "sr-only";
    status.setAttribute("data-home-language-status", "");
    status.setAttribute("role", "status");
    status.setAttribute("aria-live", "polite");
    document.body.appendChild(status);
  }

  const phrases = {
    "Language": ["Wika", "Yinaknan"],
    "Choose language": ["Pumili ng wika", "Pili hin yinaknan"],
    "Home": ["Pangunahing Pahina", "Panguna nga Pahina"],
    "About": ["Tungkol", "Mahitungod"],
    "Map": ["Mapa", "Mapa"],
    "Announcements": ["Mga Anunsyo", "Mga Pahibaro"],
    "Menu": ["Menu", "Menu"],
    "Close menu": ["Isara ang menu", "Sirad-i an menu"],
    "Primary": ["Pangunahing nabigasyon", "Panguna nga nabigasyon"],
    "Mobile": ["Mobile na nabigasyon", "Mobile nga nabigasyon"],
    "Footer": ["Footer na nabigasyon", "Footer nga nabigasyon"],
    "Resident access": ["Access ng residente", "Pag-access han residente"],
    "Sign in": ["Mag-sign in", "Mag-sign in"],
    "Sign up": ["Magparehistro", "Magrehistro"],
    "Sign out": ["Mag-sign out", "Mag-gawas"],
    "Dashboard": ["Dashboard", "Dashboard"],
    "View Live Status": ["Tingnan ang Live na Kalagayan", "Kitaa an Live nga Kahimtang"],
    "Stay Informed.": ["Manatiling may alam.", "Padayon nga magin maaram."],
    "Stay Prepared.": ["Maging handa.", "Magin andam."],
    "Stay Safe.": ["Manatiling ligtas.", "Magin talwas."],
    "Real-time flood monitoring and early warning information for Daguitan Bridge, Dulag, Leyte.": [
      "Real-time na pagsubaybay sa baha at maagang babala para sa Daguitan Bridge, Dulag, Leyte.",
      "Real-time nga pagbantay han baha ngan temprano nga pahibaro para ha Daguitan Bridge, Dulag, Leyte."
    ],
    "Flood alert status": ["Kalagayan ng babala sa baha", "Kahimtang han pahibaro ha baha"],
    "Current alert": ["Kasalukuyang babala", "Yana nga pahibaro"],
    "Current reading recorded": ["May naitalang kasalukuyang reading", "May nairekord nga yana nga reading"],
    "Last reading recorded": ["May naitalang huling reading", "May nairekord nga urhi nga reading"],
    "Last recorded alert": ["Huling naitalang babala", "Kataposan nga nairekord nga pahibaro"],
    "Alert status unavailable": ["Hindi available ang status ng babala", "Waray makuha nga kahimtang han pahibaro"],
    "Current level": ["Kasalukuyang antas", "Yana nga lebel"],
    "Last recorded": ["Huling naitala", "Kataposan nga nairekord"],
    "Current trend": ["Kasalukuyang trend", "Yana nga trend"],
    "not live": ["hindi live", "diri live"],
    "Last saved alert level": ["Huling na-save na antas ng babala", "Kataposan nga gintipigan nga Alert Level"],
    "Current alert level": ["Kasalukuyang antas ng babala", "Yana nga Alert Level"],
    "Last saved": ["Huling na-save", "Kataposan nga gintipigan"],
    "LIVE": ["LIVE", "LIVE"],
    "WAITING": ["NAGHIHINTAY", "NAGHUHULAT"],
    "INVALID": ["DI-WASTO", "DIRI BALIDO"],
    "OFFLINE": ["ISTASYON OFFLINE", "ESTASYON OFFLINE"],
    "LAST SAVED": ["HULING NA-SAVE", "KATAPOSAN NGA GINTIPIGAN"],
    "Trend": ["Trend", "Trend"],
    "Recorded trend": ["Naitalang trend", "Nairekord nga trend"],
    "Last trend": ["Huling trend", "Kataposan nga trend"],
    "Water trend": ["Trend ng tubig", "Trend han tubig"],
    "Last rise rate": ["Huling bilis ng pagtaas", "Kataposan nga kadasig han pagsaka"],
    "Rise rate": ["Bilis ng pagtaas", "Kadasig han pagsaka"],
    "Updated": ["Na-update", "Na-update"],
    "Last updated": ["Huling na-update", "Kataposan nga na-update"],
    "Last update": ["Huling update", "Kataposan nga update"],
    "No reading received": ["Walang natanggap na datos", "Waray nakarawat nga datos"],
    "Three-level flood alert scale": ["Tatlong antas ng babala sa baha", "Tulo nga lebel han pahibaro ha baha"],
    "No alert level is available.": ["Walang available na antas ng babala.", "Waray makuha nga Alert Level."],
    "Alert Level": ["Antas ng Babala", "Alert Level"],
    "ALERT LEVEL": ["ANTAS NG BABALA", "ALERT LEVEL"],
    "ALERT LEVEL 1": ["ANTAS NG BABALA 1", "ALERT LEVEL 1"],
    "ALERT LEVEL 2": ["ANTAS NG BABALA 2", "ALERT LEVEL 2"],
    "ALERT LEVEL 3": ["ANTAS NG BABALA 3", "ALERT LEVEL 3"],
    "Alert Level 2": ["Antas ng Babala 2", "Alert Level 2"],
    "Alert Level 3": ["Antas ng Babala 3", "Alert Level 3"],
    "Flood monitoring status": ["Kalagayan ng pagsubaybay sa baha", "Kahimtang han pagbantay ha baha"],
    "Current flood warning": ["Kasalukuyang babala sa baha", "Yana nga pahibaro ha baha"],
    "Last recorded flood warning": ["Huling naitalang babala sa baha", "Kataposan nga narekord nga pahibaro ha baha"],
    "Flood warning unavailable": ["Hindi available ang babala sa baha", "Waray makuha nga pahibaro ha baha"],
    "Green Warning": ["Green na babala", "Green nga pahibaro"],
    "Yellow Warning": ["Yellow na babala", "Yellow nga pahibaro"],
    "Red Warning": ["Red na babala", "Red nga pahibaro"],
    "Normal conditions": ["Normal na kondisyon", "Normal nga kahimtang"],
    "Stay prepared and monitor official advisories.": ["Manatiling handa at subaybayan ang mga opisyal na abiso.", "Mag-andam ngan bantayi an opisyal nga mga pahibaro."],
    "Remain alert and monitor official advisories.": ["Manatiling mapagmatyag at subaybayan ang mga opisyal na abiso.", "Magin alerto ngan bantayi an opisyal nga mga pahibaro."],
    "Follow evacuation instructions from authorized local officials.": ["Sundin ang mga tagubilin sa paglikas mula sa mga awtorisadong lokal na opisyal.", "Sunda an mga instruksyon ha pagbakwit tikang ha awtorisado nga lokal nga mga opisyal."],
    "No flood warning is active. Continue monitoring official advisories.": ["Walang aktibong babala sa baha. Patuloy na subaybayan ang mga opisyal na abiso.", "Waray aktibo nga pahibaro ha baha. Padayon nga bantayi an opisyal nga mga pahibaro."],
    "Follow current guidance from local officials.": ["Sundin ang kasalukuyang gabay ng mga lokal na opisyal.", "Sunda an yana nga giya han lokal nga mga opisyal."],
    "Last recorded water level": ["Huling naitalang antas ng tubig", "Kataposan nga narekord nga kahitaas han tubig"],
    "Below Alert Level 1": ["Mas mababa sa Alert Level 1", "Ubos han Alert Level 1"],
    "GREEN": ["GREEN", "GREEN"],
    "YELLOW": ["YELLOW", "YELLOW"],
    "RED": ["RED", "RED"],
    "GREEN WARNING": ["GREEN WARNING", "GREEN WARNING"],
    "WARNING": ["WARNING", "WARNING"],
    "No live data": ["Walang live na datos", "Waray live nga datos"],
    "No live alert status": ["Walang live na status ng babala", "Waray live nga kahimtang han pahibaro"],
    "No live alert": ["Walang live na babala", "Waray live nga pahibaro"],
    "NO LIVE DATA": ["WALANG LIVE NA DATOS", "WARAY LIVE NGA DATOS"],
    "NO ALERT": ["WALANG BABALA", "WARAY PAHIBARO"],
    "CURRENT ALERT LEVEL": ["KASALUKUYANG ANTAS NG BABALA", "YANA NGA ALERT LEVEL"],
    "LAST RECORDED ALERT LEVEL": ["HULING NAITALANG ANTAS NG BABALA", "KATAPOSAN NGA NAREKORD NGA ALERT LEVEL"],
    "Water level unavailable": ["Hindi available ang taas ng tubig", "Waray makuha an kahitaas han tubig"],
    "Water Trend": ["Trend ng tubig", "Trend han tubig"],
    "Rate of Rise": ["Bilis ng pagtaas", "Kadasig han pagsaka"],
    "Est. time to next alert level": ["Tinatayang oras bago ang susunod na antas ng babala", "Ginbanabana nga oras tubtob ha sunod nga Alert Level"],
    "Flood safety guide": ["Gabay sa kaligtasan sa baha", "Giya ha kaluwasan kontra baha"],
    "Know the warning levels": ["Alamin ang mga antas ng babala", "Kilalaha an mga Alert Level"],
    "Select a warning to view the marker reached, barangay protocol, and recommended resident actions.": [
      "Pumili ng babala upang makita ang naabot na marka, protocol ng barangay, at mga inirerekomendang hakbang.",
      "Pili hin pahibaro basi makita an naabot nga marka, protocol han barangay, ngan mga ginrirekomendar nga buhaton."
    ],
    "Flood warning protocols": ["Mga protocol sa babala ng baha", "Mga protocol han pahibaro ha baha"],
    "Preparedness and monitoring": ["Paghahanda at pagsubaybay", "Pag-andam ngan pagbantay"],
    "Pre-emptive evacuation": ["Maagang paglikas", "Pagtikang hin pagbakwit hin temprano"],
    "Forced evacuation": ["Sapilitang paglikas", "Pinirit nga pagbakwit"],
    "Preparedness And Monitoring": ["Paghahanda at pagsubaybay", "Pag-andam ngan pagbantay"],
    "Pre-Emptive Evacuation": ["Maagang paglikas", "Pagtikang hin pagbakwit hin temprano"],
    "Forced Evacuation": ["Sapilitang paglikas", "Pinirit nga pagbakwit"],
    "Floodwater has reached the green marker. Listen for barangay loudspeaker updates and prepare to follow evacuation guidance.": [
      "Umabot na sa berdeng marka ang tubig-baha. Makinig sa mga anunsyo ng barangay at maghanda sakaling kailanganing lumikas.",
      "Naabot na han tubig-baha an berde nga marka. Pamati ha mga pahibaro han barangay ngan magin andam kon kinahanglan bumakwit."
    ],
    "Floodwater has reached the yellow marker. Follow barangay loudspeaker updates and prepare for pre-emptive evacuation from flood-prone areas.": [
      "Umabot na sa dilaw na marka ang tubig-baha. Sundin ang mga anunsyo ng barangay at maghanda sa maagang paglikas mula sa mga lugar na binabaha.",
      "Naabot na han tubig-baha an dilaw nga marka. Sunda an mga pahibaro han barangay ngan magin andam bumakwit hin temprano tikang ha mga lugar nga nababaha."
    ],
    "Forced evacuation is under the direction of authorized local authorities. Stay away from floodwater and follow official instructions.": [
      "Ang mga awtorisadong lokal na awtoridad ang namamahala sa sapilitang paglikas. Lumayo sa tubig-baha at sundin ang mga opisyal na tagubilin.",
      "An awtorisado nga lokal nga mga awtoridad an nagdudumara han pinirit nga pagbakwit. Likayi an tubig-baha ngan sundon an opisyal nga mga sugo."
    ],
    "View protocol & actions": ["Tingnan ang protocol at mga hakbang", "Kitaa an protocol ngan mga buhaton"],
    "Choose a warning for guidance": ["Pumili ng babala para sa gabay", "Pili hin pahibaro para ha giya"],
    "View impacts and safety guidance for this level": ["Tingnan ang mga epekto at gabay sa kaligtasan para sa antas na ito", "Kitaa an mga epekto ngan giya ha kaluwasan para hini nga lebel"],
    "Live sensor data is unavailable": ["Hindi available ang live na datos ng sensor", "Waray makuha nga live nga datos han sensor"],
    "Station offline; displayed alert level is historical": ["Offline ang istasyon; makasaysayan ang ipinakitang antas ng babala", "Offline an estasyon; daan na nga datos an iginpapakita nga Alert Level"],
    "Below Alert Level 1; no official warning level is active": ["Mas mababa sa Alert Level 1; walang aktibong opisyal na babala", "Ubos han Alert Level 1; waray opisyal nga pahibaro nga aktibo"],
    "Current alert status:": ["Kasalukuyang status ng babala:", "Yana nga kahimtang han pahibaro:"],
    "Last recorded alert status:": ["Huling naitalang status ng babala:", "Kataposan nga nairekord nga kahimtang han pahibaro:"],
    "This is historical data and may not reflect current river conditions.": ["Makasaysayang datos ito at maaaring hindi sumalamin sa kasalukuyang kondisyon ng ilog.", "Daan na ini nga datos ngan bangin diri na kapariho han yana nga kahimtang han salog."],
    "Live alert status cannot be confirmed because no sensor data is available.": ["Hindi makumpirma ang kasalukuyang babala dahil walang datos mula sa sensor.", "Diri makukumpirma an yana nga pahibaro kay waray datos tikang ha sensor."],
    "Alert level unavailable": ["Hindi available ang antas ng babala", "Waray makuha nga Alert Level"],
    "Specific protocol details are unavailable. Follow current barangay and MDRRMO announcements.": [
      "Hindi available ang detalye ng protocol. Sundin ang kasalukuyang mga anunsyo ng barangay at MDRRMO.",
      "Waray makuha an detalye han protocol. Sunda an yana nga mga pahibaro han barangay ngan MDRRMO."
    ],
    "Warning protocol": ["Protocol ng babala", "Protocol han pahibaro"],
    "Close alert-level details": ["Isara ang detalye ng antas ng babala", "Sirad-i an detalye han Alert Level"],
    "Response guidance": ["Gabay sa pagtugon", "Giya ha pagbaton"],
    "What this warning means": ["Kahulugan ng babalang ito", "Kahulogan hini nga pahibaro"],
    "Alert protocol": ["Protocol ng babala", "Protocol han pahibaro"],
    "Recommended resident actions": ["Mga inirerekomendang hakbang para sa residente", "Mga ginrirekomendar nga buhaton han mga residente"],
    "Follow current barangay and MDRRMO announcements. Evacuate promptly when instructed by local officials.": [
      "Sundin ang kasalukuyang mga anunsyo ng barangay at MDRRMO. Lumikas agad kapag ipinag-utos ng mga lokal na opisyal.",
      "Sunda an yana nga mga pahibaro han barangay ngan MDRRMO. Bumakwit dayon kon igmando han lokal nga mga opisyal."
    ],
    "Alert Level 1 requires preparedness and monitoring. Barangay announcements should be made through loudspeakers.": [
      "Nangangailangan ang Antas ng Babala 1 (GREEN WARNING) ng paghahanda at patuloy na pagsubaybay. Dapat mag-anunsyo ang barangay sa pamamagitan ng loudspeaker.",
      "Kinahanglan magin andam ngan padayon nga magbantay ha Alert Level 1. Kinahanglan magpahibaro an barangay pinaagi hin loudspeaker."
    ],
    "Alert Level 1 is an official flood warning.": ["Opisyal na babala sa baha ang Alert Level 1.", "Opisyal nga pahibaro ha baha an Alert Level 1."],
    "Barangay announcements should be made through loudspeakers.": ["Dapat mag-anunsyo ang barangay sa pamamagitan ng mga loudspeaker.", "Kinahanglan magpahibaro an barangay pinaagi han mga loudspeaker."],
    "Prepare family belongings, especially items that may get wet.": ["Ihanda ang mga gamit ng pamilya, lalo na ang maaaring mabasa.", "Andama an mga gamit han pamilya, labi na an bangin mabasa."],
    "Prepare drinking water and food.": ["Maghanda ng inuming tubig at pagkain.", "Andama an mainom nga tubig ngan pagkaon."],
    "Prepare flashlights or lamps, and matches.": ["Maghanda ng flashlight o lampara at posporo.", "Andama an flashlight o lampara ngan posporo."],
    "Monitor official updates, keep essential belongings ready, and listen for barangay announcements.": [
      "Subaybayan ang mga opisyal na update, ihanda ang mahahalagang gamit, at makinig sa mga anunsyo ng barangay.",
      "Bantayi an opisyal nga mga update, andama an importante nga mga gamit, ngan pamati ha mga pahibaro han barangay."
    ],
    "Alert Level 2 (WARNING) requires pre-emptive evacuation of households in flood-prone areas.": [
      "Nangangailangan ang Antas ng Babala 2 (WARNING) ng maagang paglikas ng mga pamilyang nasa lugar na binabaha.",
      "Kinahanglan bumakwit hin temprano an mga panimalay ha mga lugar nga nababaha kon Alert Level 2 (WARNING)."
    ],
    "Floodwater has reached the yellow marking.": ["Umabot na sa dilaw na marka ang tubig-baha.", "Naabot na han tubig-baha an dilaw nga marka."],
    "Carry out pre-emptive evacuation if your household is in a flood-prone area.": ["Lumikas nang maaga kung nakatira ang inyong pamilya sa lugar na binabaha.", "Bumakwit hin temprano kon naukoy an iyo panimalay ha lugar nga nababaha."],
    "Follow barangay loudspeaker announcements and authorized local instructions.": ["Sundin ang mga anunsyo sa loudspeaker ng barangay at mga tagubilin ng awtorisadong lokal na opisyal.", "Sunda an mga pahibaro han barangay pinaagi hin loudspeaker ngan an mga sugo han awtorisado nga lokal nga mga opisyal."],
    "Alert Level 3 (WARNING) requires forced evacuation under the direction of authorized local authorities.": [
      "Nangangailangan ang Antas ng Babala 3 (WARNING) ng sapilitang paglikas sa pangunguna ng mga awtorisadong lokal na awtoridad.",
      "Kinahanglan an pinirit nga pagbakwit ha pagdumara han awtorisado nga lokal nga mga awtoridad kon Alert Level 3 (WARNING)."
    ],
    "Floodwater has reached the red marking.": ["Umabot na sa pulang marka ang tubig-baha.", "Naabot na han tubig-baha an pula nga marka."],
    "Follow forced evacuation instructions from authorized local authorities immediately.": ["Agad sundin ang utos ng sapilitang paglikas mula sa mga awtorisadong lokal na awtoridad.", "Sunda dayon an sugo han pinirit nga pagbakwit tikang ha awtorisado nga lokal nga mga awtoridad."],
    "Stay away from floodwater and use the evacuation route directed by officials.": ["Lumayo sa tubig-baha at gamitin ang rutang itinuro ng mga opisyal para sa paglikas.", "Likayi an tubig-baha ngan gamita an ruta han pagbakwit nga igintutdo han mga opisyal."],
    "Dulag weather": ["Panahon sa Dulag", "Panahon ha Dulag"],
    "Open-Meteo · Dulag area": ["Open-Meteo · Lugar ng Dulag", "Open-Meteo · Lugar han Dulag"],
    "Weather near you": ["Panahon malapit sa iyo", "Panahon hirani ha imo"],
    "Weather near your location": ["Panahon malapit sa iyong lokasyon", "Panahon hirani ha imo lokasyon"],
    "Weather in Dulag": ["Panahon sa Dulag", "Panahon ha Dulag"],
    "Feels like": ["Parang", "Bati sugad hin"],
    "Weather updated": ["Na-update ang panahon", "Na-update an panahon"],
    "Update time unavailable": ["Hindi available ang oras ng update", "Waray makuha an oras han update"],
    "24-hour forecast": ["Taya ng panahon sa susunod na 24 oras", "Tagna han panahon ha masunod nga 24 oras"],
    "Temperature and conditions by hour": ["Temperatura at kondisyon kada oras", "Temperatura ngan kahimtang kada oras"],
    "Hourly temperature forecast": ["Taya ng temperatura kada oras", "Tagna han temperatura kada oras"],
    "Hourly weather details": ["Detalye ng panahon kada oras", "Detalye han panahon kada oras"],
    "Humidity": ["Halumigmig", "Kaumog"],
    "Rain": ["Ulan", "Uran"],
    "Wind": ["Hangin", "Hanging"],
    "Rain chance": ["Tsansa ng ulan", "Posibilidad hin uran"],
    "Clouds": ["Mga ulap", "Mga dampog"],
    "Pressure": ["Presyon", "Presyon"],
    "degrees": ["digri", "digri"],
    "kilometers per hour": ["kilometro kada oras", "kilometro kada oras"],
    "Safety reminders": ["Mga paalala sa kaligtasan", "Mga pahinumdom ha kaluwasan"],
    "Prepare and monitor conditions. Barangay announcements should be made through loudspeakers.": [
      "Maghanda at subaybayan ang kondisyon. Dapat mag-anunsyo ang barangay sa pamamagitan ng loudspeaker.",
      "Mag-andam ngan bantayi an kahimtang. Kinahanglan magpahibaro an barangay pinaagi hin loudspeaker."
    ],
    "Households in flood-prone areas should evacuate pre-emptively. Barangay loudspeaker announcements should be made.": [
      "Dapat lumikas nang maaga ang mga pamilyang nasa lugar na binabaha. Dapat mag-anunsyo ang barangay sa loudspeaker.",
      "Kinahanglan bumakwit hin temprano an mga panimalay ha mga lugar nga nababaha. Kinahanglan magpahibaro an barangay pinaagi hin loudspeaker."
    ],
    "Forced evacuation is directed by authorized local authorities. Follow official instructions and stay away from floodwater.": [
      "Ang mga awtorisadong lokal na awtoridad ang namamahala sa sapilitang paglikas. Sundin ang mga opisyal na tagubilin at lumayo sa tubig-baha.",
      "An awtorisado nga lokal nga mga awtoridad an nagdudumara han pinirit nga pagbakwit. Sunda an opisyal nga mga sugo ngan likayi an tubig-baha."
    ],
    "Emergency hotlines": ["Mga emergency hotline", "Mga numero para ha emerhensya"],
    "Call MDRRMO Dulag or barangay responders if someone is trapped.": [
      "Tawagan ang MDRRMO Dulag o mga responder ng barangay kung may na-trap.",
      "Tawagi an MDRRMO Dulag o mga responder han barangay kon may na-trap."
    ],
    "DRR / Rescue": ["DRR / Pagsagip", "DRR / Pagsalbar"],
    "Bureau of Fire Protection (BFP)": ["Kawanihan ng Pagtatanggol sa Sunog (BFP)", "Bureau of Fire Protection (BFP)"],
    "Philippine National Police (PNP)": ["Pambansang Pulisya ng Pilipinas (PNP)", "Philippine National Police (PNP)"],
    "Rural Health Unit (RHU)": ["Yunit ng Kalusugan sa Kanayunan (RHU)", "Rural Health Unit (RHU)"],
    "Install · Stay ready": ["I-install · Maging handa", "I-install · Magin andam"],
    "Take flood monitoring with you": ["Dalhin ang pagsubaybay sa baha saanman", "Dad-a an pagbantay han baha bisan diin"],
    "Install the app for live levels and emergency notices. When the warning rises, be ready to act.": [
      "I-install ang app para sa live na antas at mga abiso sa emergency. Maging handang kumilos kapag tumaas ang babala.",
      "I-install an app para ha live nga mga lebel ngan pahibaro ha emerhensya. Magin andam gumios kon sumaka an pahibaro."
    ],
    "App features": ["Mga feature ng app", "Mga feature han app"],
    "Live flood levels": ["Live na antas ng baha", "Live nga mga lebel han baha"],
    "Emergency notices": ["Mga abiso sa emergency", "Mga pahibaro ha emerhensya"],
    "Quick home-screen access": ["Mabilis na access mula sa home screen", "Madagmit nga pag-abre tikang ha home screen"],
    "Install App": ["I-install ang App", "I-install an App"],
    "Use your browser menu and choose Add to Home Screen.": ["Buksan ang menu ng browser at piliin ang Idagdag sa Home Screen.", "Abrihi an menu han browser ngan piliha an Add to Home Screen."],
    "Active": ["Aktibo", "Aktibo"],
    "Quiet": ["Walang aktibong babala", "Waray aktibo nga pahibaro"],
    "For Barangay": ["Para sa Barangay", "Para ha Barangay"],
    "Municipality-wide notice": ["Abiso para sa buong munisipalidad", "Pahibaro para ha bug-os nga munisipyo"],
    "Show less": ["Ipakita nang mas kaunti", "Ipakita hin gutiay"],
    "Read full advisory": ["Basahin ang buong abiso", "Basaha an bug-os nga pahibaro"],
    "Read full announcement": ["Basahin ang buong anunsyo", "Basaha an bug-os nga pahibaro"],
    "What to do now": ["Ano ang dapat gawin ngayon", "Ano an bubuhaton yana"],
    "Do this first": ["Unahin ito", "Ini anay"],
    "Then": ["Pagkatapos", "Sunod"],
    "Keep in mind": ["Tandaan", "Hinumdumi"],
    "Next": ["Susunod", "Sunod"],
    "Alert colors are based on configured station thresholds. Follow official evacuation guidance.": [
      "Batay sa nakatakdang threshold ng istasyon ang mga kulay ng babala. Sundin ang opisyal na gabay sa paglikas.",
      "Nakasandig ha gintakda nga threshold han estasyon an mga kolor han pahibaro. Sunda an opisyal nga giya han pagbakwit."
    ],
    "Daguitan Flood Monitor home": ["Home ng Daguitan Flood Monitor", "Panguna nga pahina han Daguitan Flood Monitor"],
    "Municipality of Dulag, Leyte · MDRRMO": ["Munisipalidad ng Dulag, Leyte · MDRRMO", "Munisipyo han Dulag, Leyte · MDRRMO"],
    "Community flood awareness for Dulag, Leyte.": ["Kamalayan sa baha para sa komunidad ng Dulag, Leyte.", "Pahibaro ha baha para ha komunidad han Dulag, Leyte."],
    "Meet the developers: John Roque B. Abina, Euan Josh Amor, and Jennie Merrielle G. Lagunzad": ["Kilalanin ang mga developer: John Roque B. Abina, Euan Josh Amor, at Jennie Merrielle G. Lagunzad", "Kilalaha an mga developer: John Roque B. Abina, Euan Josh Amor, ngan Jennie Merrielle G. Lagunzad"],
    "Meet the team": ["Kilalanin ang team", "Kilalaha an team"],
    "Designed & developed by": ["Dinisenyo at binuo ni", "Gindisenyo ngan ginhimo ni"],
    "Rising": ["Tumataas", "Nagsaka"],
    "Falling": ["Bumababa", "Nanaog"],
    "Stable": ["Hindi nagbabago", "Waray pagbag-o"],
    "Steady": ["Hindi nagbabago", "Waray pagbag-o"],
    "Unavailable": ["Hindi available", "Waray makuha"],
    "No sensor reading": ["Walang nabasang datos ng sensor", "Waray pagbasa tikang ha sensor"],
    "Normal": ["Normal", "Normal"],
    "No rising trend": ["Walang tumataas na trend", "Waray trend nga nagsasaka"],
    "Station offline": ["Offline ang istasyon", "Offline an estasyon"],
    "View alert": ["Tingnan ang babala", "Kitaa an pahibaro"],
    "Notifications, no unread alerts": ["Mga notification, walang hindi pa nababasang babala", "Mga pahibaro, waray pa nababasa nga alerto"],
    "Open menu": ["Buksan ang menu", "Abrihi an menu"],
    "or": ["o", "o"],
    "Show Daguitan weather": ["Ipakita ang panahon sa Daguitan", "Ipakita an panahon ha Daguitan"],
    "Use my location": ["Gamitin ang lokasyon ko", "Gamita an akon lokasyon"],
    "Nearby weather estimate.": ["Tinatayang panahon sa malapit.", "Ginbanabana nga panahon ha hirani."],
    "Showing Daguitan weather.": ["Ipinapakita ang panahon sa Daguitan.", "Iginpapakita an panahon ha Daguitan."],
    "Wait a minute before refreshing nearby weather.": ["Maghintay ng isang minuto bago i-refresh ang panahon sa malapit.", "Hulata hin usa ka minuto antes i-refresh an panahon ha hirani."],
    "Nearby weather unavailable; keeping the last reading.": ["Hindi available ang panahon sa malapit; pananatilihin ang huling datos.", "Waray makuha an panahon ha hirani; tipigan an kataposan nga datos."],
    "Location is unavailable in this browser.": ["Hindi available ang lokasyon sa browser na ito.", "Waray makuha an lokasyon ha browser ini."],
    "Waiting for device location…": ["Hinihintay ang lokasyon ng device…", "Naghuhulat han lokasyon han device…"],
    "Finding nearby weather… Your location is sent to Open-Meteo for an estimate and is not saved by this app.": [
      "Hinahanap ang panahon sa malapit… Ipinapadala ang lokasyon mo sa Open-Meteo para sa pagtataya at hindi ito sine-save ng app na ito.",
      "Ginbibiling an panahon ha hirani… Iginpapadara an imo lokasyon ha Open-Meteo para ha banabana ngan diri ini gintitipigan hini nga app."
    ],
    "Location permission was denied.": ["Tinanggihan ang pahintulot sa lokasyon.", "Waray tuguti an pag-access ha lokasyon."],
    "Could not get location. Check device settings and try again.": ["Hindi makuha ang lokasyon. Tingnan ang settings ng device at subukan muli.", "Waray makuha an lokasyon. Susiha an settings han device ngan sarihi utro."],
    "Language set to English.": ["Itinakda ang wika sa English.", "Ginbutang an yinaknan ha English."],
    "Language set to Tagalog.": ["Itinakda ang wika sa Tagalog.", "Ginbutang an yinaknan ha Tagalog."],
    "Language set to Waray-Waray.": ["Itinakda ang wika sa Waray-Waray.", "Ginbutang an yinaknan ha Waray-Waray."],
    "Language changed for this visit only because browser storage is unavailable.": ["Wika para sa pagbisitang ito lamang dahil hindi available ang storage ng browser.", "Yinaknan para la hini nga pagbisita kay waray makuha an storage han browser."],
    "Could not read the saved language preference; English will be used.": ["Hindi mabasa ang naka-save na wika; English ang gagamitin.", "Diri nabasa an gintipigan nga yinaknan; English an gagamiton."]
  };

  const supplementalPhrases = {
    "Clear sky": ["Maaliwalas", "Matin-aw an langit"],
    "Mainly clear": ["Kadalasang maaliwalas", "Kasagaran matin-aw an langit"],
    "Mostly clear": ["Kadalasang maaliwalas", "Kasagaran matin-aw an langit"],
    "Partly cloudy": ["Bahagyang maulap", "May pipira nga dampog"],
    "Overcast": ["Makapal ang ulap", "Madampog"],
    "Flood monitoring, preparedness, and community operations photos": ["Mga larawan ng pagsubaybay sa baha, paghahanda, at operasyon ng komunidad", "Mga retrato han pagbantay ha baha, pag-andam, ngan mga operasyon han komunidad"],
    "Flood Monitoring activity in Dulag, Leyte": ["Aktibidad sa pagsubaybay sa baha sa Dulag, Leyte", "Aktibidad han pagbantay ha baha ha Dulag, Leyte"],
    "Gawad Kahandaan activity in Dulag, Leyte": ["Aktibidad ng Gawad Kahandaan sa Dulag, Leyte", "Aktibidad han Gawad Kahandaan ha Dulag, Leyte"],
    "River Cleaning for Safer Dulag activity in Dulag, Leyte": ["Aktibidad ng paglilinis ng ilog para sa mas ligtas na Dulag", "Aktibidad han paglimpyo han salog para ha mas talwas nga Dulag"],
    "Municipality of Dulag, Leyte.": ["Munisipalidad ng Dulag, Leyte.", "Munisipyo han Dulag, Leyte."],
    "Fog": ["Maulap na hamog", "Gabon"],
    "Depositing rime fog": ["Hamog na may yelo", "Gabon nga may yelo"],
    "Light drizzle": ["Mahinang ambon", "Malumo nga ambon"],
    "Moderate drizzle": ["Katamtamang ambon", "Kasagaran nga ambon"],
    "Dense drizzle": ["Makapal na ambon", "Madakmol nga ambon"],
    "Slight rain": ["Mahinang ulan", "Malumo nga uran"],
    "Moderate rain": ["Katamtamang ulan", "Kasagaran nga uran"],
    "Heavy rain": ["Malakas na ulan", "Makusog nga uran"],
    "Rain showers": ["Panaka-nakang ulan", "Panalagsa nga uran"],
    "Violent rain showers": ["Napakalakas na buhos ng ulan", "Mabangis nga buhos han uran"],
    "Thunderstorm": ["Kulog at pagkidlat", "Kulog ngan kidlat"],
    "Thunderstorm with hail": ["Kulog at pagkidlat na may yelo", "Kulog ngan kidlat nga may yelo"],
    "Snow": ["Niyebe", "Niyebe"],
    "Storm": ["Bagyo", "Bagyo"],
    "Showers": ["Mga pag-ulan", "Mga uran"],
    "Clear": ["Maaliwalas", "Matin-aw"],
    "Partly": ["Bahagyang maulap", "May pipira nga dampog"],
    "Drizzle": ["Ambon", "Ambon"],
    "Rain": ["Ulan", "Uran"],
    "Hail": ["Yelo", "Yelo"],
    "Today": ["Ngayon", "Yana"],
    "Now": ["Ngayon", "Yana"],
    "Day": ["Araw", "Adlaw"],
    "Forecast": ["Taya ng panahon", "Tagna han panahon"],
    "Mon": ["Lun", "Lun"],
    "Tue": ["Mar", "Mar"],
    "Wed": ["Miy", "Miy"],
    "Thu": ["Huw", "Huw"],
    "Fri": ["Biy", "Biy"],
    "Sat": ["Sab", "Sab"],
    "Sun": ["Lin", "Dom"],
    "Overview": ["Pangkalahatang-ideya", "Kabilogan"],
    "Operations": ["Mga Operasyon", "Mga Operasyon"],
    "Administration": ["Administrasyon", "Pagdumara"],
    "Live Monitoring": ["Live na Pagsubaybay", "Live nga Pagbantay"],
    "Monitoring History": ["Kasaysayan ng Pagsubaybay", "Kasaysayan han Pagbantay"],
    "Flood Alerts": ["Mga Babala sa Baha", "Mga Pahibaro ha Baha"],
    "Sensor Status": ["Status ng Sensor", "Kahimtang han Sensor"],
    "Community Reports": ["Mga Ulat ng Komunidad", "Mga Report han Komunidad"],
    "Evacuation Centers": ["Mga Sentro ng Paglikas", "Mga Sentro han Pagbakwit"],
    "Hazard Map Pins": ["Mga Marka ng Panganib sa Mapa", "Mga Marka han Peligro ha Mapa"],
    "SMS Broadcast": ["Pagpapadala ng SMS", "Pagpahibaro pinaagi hin SMS"],
    "Residents": ["Mga Residente", "Mga Residente"],
    "Shared Family Plans": ["Mga Pinagsasaluhang Plano ng Pamilya", "Mga Gindudumara nga Plano han Pamilya"],
    "Reports": ["Mga Ulat", "Mga Report"],
    "Settings": ["Mga Setting", "Mga Setting"],
    "Logout": ["Mag-log out", "Mag-log out"],
    "Public site": ["Pampublikong site", "Pampubliko nga site"],
    "Sync to cloud": ["I-sync sa cloud", "I-sync ha cloud"],
    "Flood conditions": ["Kondisyon ng baha", "Kahimtang han baha"],
    "Water status": ["Kalagayan ng tubig", "Kahimtang han tubig"],
    "Current readings and proximity to warning levels": ["Kasalukuyang mga reading at layo sa mga antas ng babala", "Yana nga mga reading ngan kahirani ha mga Alert Level"],
    "Water level": ["Taas ng tubig", "Kahitaas han tubig"],
    "Warning level": ["Antas ng babala", "Alert Level"],
    "Average": ["Karaniwan", "Kasagaran"],
    "Range": ["Saklaw", "Sakob"],
    "reading": ["reading", "reading"],
    "readings": ["mga reading", "mga reading"],
    "60 min ago": ["60 minuto ang nakalipas", "60 minutos an naglabay"],
    "Rate of rise": ["Bilis ng pagtaas", "Kadasig han pagsaka"],
    "Estimated Time to Next Alert Level": ["Tinatayang Oras Bago ang Susunod na Antas ng Babala", "Ginbanabana nga Oras Tubtob ha Sunod nga Alert Level"],
    "Distance to next warning threshold": ["Layo sa susunod na hangganan ng babala", "Kahilayo ha sunod nga limitasyon han pahibaro"],
    "System connectivity": ["Koneksiyon ng system", "Koneksyon han sistema"],
    "Station health": ["Kalagayan ng istasyon", "Kahimtang han estasyon"],
    "Sensor and internet connection status": ["Status ng sensor at koneksiyon sa internet", "Kahimtang han sensor ngan koneksyon ha internet"],
    "Sensor": ["Sensor", "Sensor"],
    "Internet": ["Internet", "Internet"],
    "Response & data sync": ["Pagtugon at pag-sync ng datos", "Pagbaton ngan pag-sync han datos"],
    "Alerts that need attention and queued cloud updates": ["Mga alertong nangangailangan ng pansin at nakapilang update sa cloud", "Mga pahibaro nga kinahanglan atubangon ngan nakapilang mga update ha cloud"],
    "Active alerts": ["Mga aktibong babala", "Mga aktibo nga pahibaro"],
    "Pending cloud sync": ["Nakabinbing pag-sync sa cloud", "Naghuhulat nga pag-sync ha cloud"],
    "rows": ["mga hanay", "mga row"],
    "Live telemetry": ["Live na telemetry", "Live nga telemetry"],
    "Real-time water level": ["Real-time na taas ng tubig", "Real-time nga kahitaas han tubig"],
    "Water level over the past 60 minutes, measured against flood warning thresholds.": ["Taas ng tubig sa nakalipas na 60 minuto kumpara sa mga hangganan ng babala sa baha.", "Kahitaas han tubig ha naglabay nga 60 minutos, ikinukumpara ha mga limitasyon han pahibaro ha baha."],
    "Updates every 5 seconds": ["Nag-a-update kada 5 segundo", "Nag-a-update kada 5 segundo"],
    "No recent readings": ["Walang kamakailang reading", "Waray bag-o nga reading"],
    "No sensor readings were received in the past 60 minutes. The chart will update when fresh telemetry arrives.": ["Walang natanggap na reading mula sa sensor sa nakalipas na 60 minuto. Mag-a-update ang chart kapag may bagong telemetry.", "Waray nakarawat nga reading tikang ha sensor ha naglabay nga 60 minutos. Mag-a-update an chart kon may bag-o nga telemetry."],
    "Current warning": ["Kasalukuyang babala", "Yana nga pahibaro"],
    "Resident account": ["Account ng residente", "Account han residente"],
    "Resident portal navigation": ["Nabigasyon ng resident portal", "Nabigasyon han resident portal"],
    "Open resident navigation": ["Buksan ang nabigasyon ng residente", "Abrihi an nabigasyon han residente"],
    "Close resident navigation": ["Isara ang nabigasyon ng residente", "Sirad-i an nabigasyon han residente"],
    "Change profile picture": ["Palitan ang larawan sa profile", "Ilisi an retrato han profile"],
    "Go Bag": ["Go Bag", "Go Bag"],
    "Flood / Hazard Reports": ["Mga Ulat sa Baha / Panganib", "Mga Report ha Baha / Peligro"],
    "My Profile": ["Aking Profile", "Akong Profile"],
    "Help / How to Use": ["Tulong / Paano Gamitin", "Bulig / Paonan-o Gamiton"],
    "Resident readiness · Dulag, Leyte": ["Paghahanda ng residente · Dulag, Leyte", "Pag-andam han residente · Dulag, Leyte"],
    "Keep essential supplies together so your household can move quickly when MDRRMO or barangay officials issue an evacuation instruction.": ["Pagsama-samahin ang mahahalagang kagamitan upang mabilis makakilos ang inyong sambahayan kapag naglabas ng utos sa paglikas ang MDRRMO o mga opisyal ng barangay.", "Tipiga nga urosa an importante nga mga suplay basi makagios dayon an iyo panimalay kon magpagawas hin sugo ha pagbakwit an MDRRMO o mga opisyal han barangay."],
    "Before heavy rain": ["Bago ang malakas na ulan", "Antes han makusog nga uran"],
    "Keep it ready near an exit": ["Ihanda ito malapit sa labasan", "Andama ini hirani ha gawasan"],
    "Check medicines, batteries, drinking water, and important documents regularly.": ["Regular na tingnan ang mga gamot, baterya, inuming tubig, at mahahalagang dokumento.", "Regular nga usisaha an mga medisina, baterya, mainom nga tubig, ngan importante nga mga dokumento."],
    "Works without a connection": ["Gumagana kahit walang koneksiyon", "Gumagana bisan waray koneksyon"],
    "Keep emergency steps available offline": ["Panatilihing available offline ang mga hakbang sa emergency", "Tipigi nga magagamit offline an mga pitad ha emerhensya"],
    "Open the guide once while online so this device can keep a copy for when service is unavailable.": ["Buksan ang gabay habang online upang makapag-imbak ang device na ito ng kopya para magamit kapag walang serbisyo.", "Abrihi an giya samtang online basi matipigan hini nga device an kopya kon waray serbisyo."],
    "Open offline emergency guide": ["Buksan ang offline na gabay pang-emergency", "Abrihi an offline nga giya para ha emerhensya"],
    "Offline guide availability will be checked on this device.": ["Susuriin sa device na ito kung available ang offline na gabay.", "Sususihon hini nga device kon magagamit an offline nga giya."],
    "Household readiness checklist": ["Checklist ng kahandaan ng sambahayan", "Checklist han kaandam han panimalay"],
    "Open a category and check off the supplies you have ready.": ["Magbukas ng kategorya at lagyan ng tsek ang mga nakahanda nang kagamitan.", "Abrihi an kategorya ngan markahi an mga suplay nga andam na."],
    "Community safety · Dulag, Leyte": ["Kaligtasan ng komunidad · Dulag, Leyte", "Kaluwasan han komunidad · Dulag, Leyte"],
    "Report flooding, rising water, blocked drainage, or another local hazard that the bridge monitor may not detect.": ["Iulat ang pagbaha, pagtaas ng tubig, baradong daluyan, o ibang panganib sa lugar na maaaring hindi matukoy ng monitor ng tulay.", "Ireport an pagbaha, pagsaka han tubig, bara nga kanal, o iba nga peligro nga bangin diri makita han bridge monitor."],
    "Not an emergency service": ["Hindi ito serbisyong pang-emergency", "Diri ini serbisyo para ha emerhensya"],
    "Reports are reviewed by MDRRMO and may not receive an immediate response. If anyone is in immediate danger, do not wait for this form—follow official emergency instructions and contact local responders directly.": ["Susuriin ng MDRRMO ang mga ulat at maaaring hindi agad makatugon. Kung may taong nasa agarang panganib, huwag hintayin ang form na ito—sundin ang opisyal na tagubilin sa emergency at direktang makipag-ugnayan sa mga lokal na responder.", "Sususihon han MDRRMO an mga report ngan bangin diri dayon makabaton. Kon may-ada nga aada ha peligro, ayaw hulata ini nga form—sunda an opisyal nga mga sugo ha emerhensya ngan tawagi dayon an lokal nga mga responder."],
    "Submit a report": ["Magsumite ng ulat", "Magpadara hin report"],
    "What did you observe?": ["Ano ang inyong nakita?", "Ano an iyo nakita?"],
    "Share a specific location and what you saw. Photo is optional.": ["Ibahagi ang tiyak na lokasyon at ang inyong nakita. Opsyonal ang larawan.", "Ihatag an eksakto nga lokasyon ngan an iyo nakita. Opsyonal an retrato."],
    "Report type": ["Uri ng ulat", "Klase han report"],
    "Select type": ["Pumili ng uri", "Pili hin klase"],
    "Flooding": ["Pagbaha", "Pagbaha"],
    "Blocked drainage": ["Baradong daluyan ng tubig", "Barado nga kanal"],
    "Rising water": ["Tumataas na tubig", "Nagsasaka nga tubig"],
    "Other hazard": ["Iba pang panganib", "Iba nga peligro"],
    "Select barangay": ["Pumili ng barangay", "Pili hin barangay"],
    "Street, landmark, or location": ["Kalye, palatandaan, o lokasyon", "Kalsada, landmark, o lokasyon"],
    "Nearby road, bridge, school, or recognizable place": ["Kalapit na kalsada, tulay, paaralan, o madaling makilalang lugar", "Hirani nga kalsada, tulay, eskwelahan, o kilala nga lugar"],
    "Describe what you observed and when. Do not include sensitive personal information.": ["Ilarawan kung ano ang nakita ninyo at kung kailan. Huwag magsama ng sensitibong personal na impormasyon.", "Ihulagway kon ano an iyo nakita ngan kon san-o. Ayaw pag-upod hin sensitibo nga personal nga impormasyon."],
    "Description": ["Paglalarawan", "Paghulagway"],
    "Resident guide": ["Gabay para sa residente", "Giya para ha residente"],
    "A practical guide to reading flood updates and getting your household ready. In an emergency, follow official instructions from MDRRMO and barangay officials.": ["Praktikal na gabay sa pagbasa ng mga update sa baha at paghahanda ng inyong sambahayan. Sa emergency, sundin ang mga opisyal na tagubilin ng MDRRMO at mga opisyal ng barangay.", "Praktikal nga giya ha pagbasa han mga update ha baha ngan pag-andam han iyo panimalay. Ha emerhensya, sunda an opisyal nga mga sugo han MDRRMO ngan mga opisyal han barangay."],
    "View live status": ["Tingnan ang live na kalagayan", "Kitaa an live nga kahimtang"],
    "Find evacuation centers": ["Maghanap ng mga sentro ng paglikas", "Pamiling hin mga sentro han pagbakwit"],
    "Portal basics": ["Mga pangunahing kaalaman sa portal", "Mga basiko han portal"],
    "Know what to do": ["Alamin ang dapat gawin", "Hibaro-i an angay buhaton"],
    "Use these tools to stay informed and prepare before conditions change.": ["Gamitin ang mga tool na ito upang manatiling may alam at makapaghanda bago magbago ang kondisyon.", "Gamita ini nga mga tool basi magin maaram ngan makapaghanda antes magbag-o an kahimtang."],
    "Read the water level": ["Basahin ang taas ng tubig", "Basaha an kahitaas han tubig"],
    "Know where to go": ["Alamin kung saan pupunta", "Hibaro-i kon diin makadto"],
    "Follow official advisories": ["Sundin ang mga opisyal na abiso", "Sunda an opisyal nga mga pahibaro"],
    "Open dashboard": ["Buksan ang dashboard", "Abrihi an dashboard"],
    "Open Go Bag checklist": ["Buksan ang checklist ng Go Bag", "Abrihi an checklist han Go Bag"],
    "Read announcements": ["Basahin ang mga anunsyo", "Basaha an mga pahibaro"],
    "How to use the resident portal": ["Paano gamitin ang resident portal", "Paonan-o gamiton an resident portal"],
    "Evacuation center": ["Sentro ng paglikas", "Sentro han pagbakwit"],
    "Nearest center": ["Pinakamalapit na sentro", "Pinakahirani nga sentro"],
    "Get directions": ["Kumuha ng direksiyon", "Kuhaa an direksyon"],
    "Get directions in Google Maps in a new tab": ["Kumuha ng direksiyon sa Google Maps sa bagong tab", "Kuhaa an direksyon ha Google Maps ha bag-o nga tab"],
    "Open Street View": ["Buksan ang Street View", "Abrihi an Street View"],
    "Open Google Street View at this location in a new tab": ["Buksan ang Google Street View sa lokasyong ito sa bagong tab", "Abrihi an Google Street View hini nga lugar ha bag-o nga tab"],
    "Route safety reminder": ["Paalala sa kaligtasan ng ruta", "Pahinumdom ha kaluwasan han ruta"],
    "Google Maps may route you near reported hazards and may not include this map's hazard reports. Review the hazard pins and follow current MDRRMO guidance before continuing.": ["Maaaring ilapit ka ng Google Maps sa mga naiulat na panganib at maaaring hindi kasama sa ruta ang mga ulat sa mapang ito. Suriin ang mga hazard pin at sundin ang kasalukuyang gabay ng MDRRMO bago magpatuloy.", "Bangin dad-on ka han Google Maps hirani ha mga report nga peligro ngan bangin diri upod ha ruta an mga report hini nga mapa. Usisaha an mga hazard pin ngan sundon an yana nga giya han MDRRMO antes magpadayon."],
    "Continue to Google Maps": ["Magpatuloy sa Google Maps", "Padayon ha Google Maps"],
    "Stay on this map": ["Manatili sa mapang ito", "Magpabilin hini nga mapa"],
    "No evacuation centers are currently listed.": ["Walang kasalukuyang nakalistang sentro ng paglikas.", "Waray yana nakalista nga mga sentro han pagbakwit."],
    "My account": ["Aking account", "Akong account"],
    "Save changes": ["I-save ang mga pagbabago", "Tipigi an mga pagbag-o"],
    "Update profile": ["I-update ang profile", "I-update an profile"],
    "Current password": ["Kasalukuyang password", "Yana nga password"],
    "New password": ["Bagong password", "Bag-o nga password"],
    "Confirm new password": ["Kumpirmahin ang bagong password", "Kumpirmaha an bag-o nga password"],
    "Notification preferences": ["Mga kagustuhan sa notification", "Mga karuyag ha notification"],
    "Alert Level 2": ["Antas ng Babala 2", "Alert Level 2"],
    "Alert Level 3": ["Antas ng Babala 3", "Alert Level 3"],
    "MDRRMO guidance": ["Gabay ng MDRRMO", "Giya han MDRRMO"],
    "Review queue": ["Pila ng mga susuriin", "Pila han mga sususihon"],
    "Daily reports by issue type over the last 90 days.": ["Araw-araw na mga ulat ayon sa uri ng isyu sa nakalipas na 90 araw.", "Adlaw-adlaw nga mga report sumala han klase han isyu ha naglabay nga 90 ka adlaw."],
    "Find reports": ["Maghanap ng mga ulat", "Pamiling hin mga report"],
    "All barangays": ["Lahat ng barangay", "Ngatanan nga barangay"],
    "Report queue": ["Pila ng mga ulat", "Pila han mga report"],
    "Download formal PDF": ["I-download ang pormal na PDF", "I-download an opisyal nga PDF"],
    "View report and review": ["Tingnan at suriin ang ulat", "Kitaa ngan usisaha an report"],
    "Submitted by": ["Isinumite ni", "Iginpadara ni"],
    "Set the report’s current status. You can also send the resident a helpful update.": ["Itakda ang kasalukuyang status ng ulat. Maaari ka ring magpadala sa residente ng kapaki-pakinabang na update.", "Itakda an yana nga kahimtang han report. Mahimo ka liwat magpadara hin mapulsanon nga update ha residente."],
    "Historical monitoring": ["Makasaysayang pagsubaybay", "Kasaysayan han pagbantay"],
    "All dates and timestamps use Dulag local time.": ["Gumagamit ng lokal na oras ng Dulag ang lahat ng petsa at timestamp.", "An ngatanan nga petsa ngan timestamp nagamit han lokal nga oras han Dulag."],
    "Custom range": ["Pasadyang saklaw", "Pinili nga saklaw"],
    "Water level trend analysis": ["Pagsusuri ng trend ng taas ng tubig", "Pagsusuri han trend han kahitaas han tubig"],
    "Flood alert distribution": ["Pagkakahati ng mga babala sa baha", "Pagkabahin han mga pahibaro ha baha"],
    "Current station snapshot": ["Kasalukuyang buod ng istasyon", "Yana nga snapshot han estasyon"],
    "Sensor connection": ["Koneksiyon ng sensor", "Koneksyon han sensor"],
    "Alert history": ["Kasaysayan ng babala", "Kasaysayan han pahibaro"],
    "Severity": ["Tindi", "Kagrabe"],
    "Oldest": ["Pinakaluma", "Pinakadaan"],
    "When": ["Kailan", "San-o"],
    "Title": ["Pamagat", "Titulo"],
    "Level": ["Antas", "Lebel"],
    "Water": ["Tubig", "Tubig"],
    "Status": ["Status", "Kahimtang"],
    "Acknowledged by": ["Kinumpirma ni", "Ginkumpirma ni"],
    "Name not recorded": ["Hindi naitala ang pangalan", "Waray marekord nga ngaran"],
    "Edit": ["I-edit", "I-edit"],
    "Delete": ["Burahin", "Pawasa"],
    "Delete center": ["Burahin ang sentro", "Pawasa an sentro"],
    "Cancel": ["Kanselahin", "Kanselahon"],
    "Save": ["I-save", "Tipigi"],
    "Search": ["Maghanap", "Pamiling"],
    "Clear filters": ["I-clear ang mga filter", "Kuhaa an mga filter"],
    "Clear filter": ["I-clear ang filter", "Kuhaa an filter"],
    "All classifications": ["Lahat ng klasipikasyon", "Ngatanan nga klasipikasyon"],
    "No centers match your search. Try a different name, barangay, or address.": ["Walang sentrong tumutugma sa paghahanap. Subukan ang ibang pangalan, barangay, o address.", "Waray sentro nga kapariho han imo ginbiling. Sarihi an iba nga ngaran, barangay, o address."],
    "No hazard pins match your search or classification. Adjust the filters and try again.": ["Walang pin ng panganib na tumutugma sa paghahanap o klasipikasyon. Baguhin ang mga filter at subukan muli.", "Waray hazard pin nga kapariho han ginbiling o klasipikasyon. Usbon an mga filter ngan sarihi utro."],
    "No recipients match your search. Try another name or mobile number.": ["Walang recipient na tumutugma sa paghahanap. Subukan ang ibang pangalan o numero ng mobile.", "Waray recipient nga kapariho han ginbiling. Sarihi an iba nga ngaran o numero han mobile."],
    "Emergency communication": ["Komunikasyon sa emerhensya", "Komunikasyon ha emerhensya"],
    "Not submitted": ["Hindi naisumite", "Waray maipadara"],
    "Select all visible": ["Piliin lahat ng nakikita", "Pilia an ngatanan nga nakikita"],
    "Resident directory": ["Direktoryo ng mga residente", "Direktoryo han mga residente"],
    "Registered residents": ["Mga rehistradong residente", "Mga rehistrado nga residente"],
    "Most recent sign-in": ["Pinakahuling pag-sign in", "Pinakabag-o nga pag-sign in"],
    "Newest first": ["Pinakabago muna", "Pinakabag-o anay"],
    "IP address": ["IP address", "IP address"],
    "Registered community member": ["Rehistradong miyembro ng komunidad", "Rehistrado nga kaapi han komunidad"],
    "No resident accounts are registered yet. Community members can sign up on the public site.": ["Wala pang rehistradong account ng residente. Maaaring magparehistro ang mga miyembro ng komunidad sa pampublikong site.", "Waray pa rehistrado nga account han residente. Mahimo magrehistro an mga kaapi han komunidad ha pampubliko nga site."],
    "Privacy & consent": ["Pagkapribado at pahintulot", "Pribasiya ngan pagtugot"],
    "Classification": ["Klasipikasyon", "Klasipikasyon"],
    "Evacuation destination": ["Destinasyon ng paglikas", "Destinasyon han pagbakwit"],
    "Family meeting point": ["Tagpuan ng pamilya", "Tagboan han pamilya"],
    "Transport assistance": ["Tulong sa transportasyon", "Bulig ha transportasyon"],
    "Support needs": ["Mga pangangailangan sa suporta", "Mga panginahanglan hin suporta"],
    "Not provided": ["Hindi ibinigay", "Waray iginhatag"],
    "Location directory": ["Direktoryo ng mga lokasyon", "Direktoryo han mga lokasyon"],
    "visible to residents": ["nakikita ng mga residente", "nakikita han mga residente"],
    "Showing all": ["Ipinapakita lahat ng", "Iginpapakita an ngatanan nga"],
    "centers": ["mga sentro", "mga sentro"],
    "Choose a point on the map to place the center pin.": ["Pumili ng punto sa mapa upang ilagay ang pin ng sentro.", "Pili hin punto ha mapa basi ibutang an marka han sentro."],
    "Map preview from this center’s coordinates": ["Preview ng mapa mula sa mga coordinate ng sentrong ito", "Preview han mapa tikang ha mga coordinate hini nga sentro"],
    "Map coordinates": ["Mga coordinate ng mapa", "Mga coordinate han mapa"],
    "Select a barangay": ["Pumili ng barangay", "Pili hin barangay"],
    "Street or landmark, Dulag, Leyte": ["Kalye o palatandaan, Dulag, Leyte", "Kalsada o landmark, Dulag, Leyte"],
    "Upload a recent photo (JPG, PNG, or WebP; up to 3 MB). Residents can view it with the center details.": ["Mag-upload ng kamakailang larawan (JPG, PNG, o WebP; hanggang 3 MB). Makikita ito ng mga residente kasama ng detalye ng sentro.", "Mag-upload hin bag-o nga retrato (JPG, PNG, o WebP; tubtob 3 MB). Makikita ini han mga residente upod han detalye han sentro."],
    "Admin Dashboard": ["Dashboard ng Admin", "Dashboard han Admin"],
    "Operations overview": ["Pangkalahatang-ideya ng mga operasyon", "Kabilogan han mga operasyon"],
    "Live Flood Monitoring": ["Live na Pagsubaybay sa Baha", "Live nga Pagbantay han Baha"],
    "Monitoring history": ["Kasaysayan ng Pagsubaybay", "Kasaysayan han Pagbantay"],
    "Flood alerts": ["Mga Babala sa Baha", "Mga Pahibaro ha Baha"],
    "Sensor & connectivity": ["Sensor at koneksiyon", "Sensor ngan koneksyon"],
    "Community reports": ["Mga Ulat ng Komunidad", "Mga Report han Komunidad"],
    "SMS broadcast": ["Pag-broadcast ng SMS", "Pag-broadcast hin SMS"],
    "Resident accounts": ["Mga Account ng Residente", "Mga Account han Residente"],
    "Shared family evacuation plans": ["Mga Pinagsasaluhang Plano ng Pamilya para sa Paglikas", "Mga Gindurungan nga Plano han Pamilya para ha Pagbakwit"],
    "Evacuation centers": ["Mga Sentro ng Paglikas", "Mga Sentro han Pagbakwit"],
    "Hazard map pins": ["Mga Marka ng Panganib sa Mapa", "Mga Marka han Peligro ha Mapa"],
    "Real-time Daguitan Bridge telemetry, threshold-based warnings, and station health for MDRRMO Dulag.": ["Real-time na telemetry ng Daguitan Bridge, mga babalang batay sa threshold, at kalagayan ng istasyon para sa MDRRMO Dulag.", "Real-time nga telemetry han Daguitan Bridge, mga pahibaro nga basado ha threshold, ngan kahimtang han estasyon para ha MDRRMO Dulag."],
    "Real-time water-level monitoring and flood condition assessment at Daguitan Bridge, Dulag, Leyte.": ["Real-time na pagsubaybay sa taas ng tubig at pagtatasa ng kondisyon ng baha sa Daguitan Bridge, Dulag, Leyte.", "Real-time nga pagbantay han kahitaas han tubig ngan pagsusi han kahimtang han baha ha Daguitan Bridge, Dulag, Leyte."],
    "Stored ultrasonic readings with trend, rate of rise, and threshold classification.": ["Mga nakaimbak na ultrasonic reading kasama ang trend, bilis ng pagtaas, at klasipikasyon ng threshold.", "Mga gintipigan nga ultrasonic reading upod an trend, kadasig han pagsaka, ngan klasipikasyon han threshold."],
    "Threshold-based warnings (not AI predictions). Acknowledge alerts after MDRRMO review.": ["Mga babalang batay sa threshold (hindi hula ng AI). Kumpirmahin ang mga alerto pagkatapos suriin ng MDRRMO.", "Mga pahibaro nga basado ha threshold (diri tagna han AI). Kumpirmaha an mga alerto katapos usisahon han MDRRMO."],
    "Live device health, telemetry freshness, network status, and cloud upload queue for the bridge station.": ["Live na kalagayan ng device, pagiging bago ng telemetry, status ng network, at pila ng upload sa cloud para sa istasyon ng tulay.", "Live nga kahimtang han device, kabag-o han telemetry, kahimtang han network, ngan pila han upload ha cloud para han estasyon han tulay."],
    "Create and publish MDRRMO advisories for the resident portal and public site.": ["Gumawa at maglathala ng mga advisory ng MDRRMO para sa resident portal at pampublikong site.", "Paghimo ngan pagpublikar hin mga advisory han MDRRMO para ha resident portal ngan pampubliko nga site."],
    "Review resident-submitted flood and hazard reports, update their status, and share follow-up information.": ["Suriin ang mga ulat ng residente tungkol sa baha at panganib, i-update ang status ng mga ito, at magbahagi ng karagdagang impormasyon.", "Usisaha an mga report han residente mahitungod han baha ngan peligro, i-update an kahimtang hito, ngan maghatag hin dugang nga impormasyon."],
    "Broadcast a reviewed alert to residents with mobile numbers on file, or manage automatic status alerts.": ["Mag-broadcast ng nasuring alerto sa mga residenteng may nakatalang numero ng mobile, o pamahalaan ang mga awtomatikong alerto sa status.", "Mag-broadcast hin nasusi nga alerto ha mga residente nga may nakarekord nga numero han mobile, o dumaraon an awtomatiko nga mga alerto."],
    "Registered community members with contact details and account status.": ["Mga rehistradong miyembro ng komunidad kasama ang detalye ng contact at status ng account.", "Mga rehistrado nga kaapi han komunidad upod an detalye han contact ngan kahimtang han account."],
    "View plans residents have deliberately shared with MDRRMO to support evacuation coordination.": ["Tingnan ang mga planong kusang ibinahagi ng mga residente sa MDRRMO upang makatulong sa koordinasyon ng paglikas.", "Kitaa an mga plano nga tinuyo nga iginpaambit han mga residente ha MDRRMO basi suportahan an koordinasyon han pagbakwit."],
    "Summary snapshot for briefings and documentation.": ["Buod para sa mga briefing at dokumentasyon.", "Sumaryo para ha mga briefing ngan dokumentasyon."],
    "Pin official evacuation locations by barangay for resident directions and emergency planning.": ["I-pin ang mga opisyal na lokasyon ng paglikas ayon sa barangay para sa direksiyon ng mga residente at pagpaplano sa emergency.", "I-pin an opisyal nga mga lokasyon han pagbakwit kada barangay para ha direksyon han mga residente ngan pagplano ha emerhensya."],
    "Mark hazard locations on the resident map. Marker colors identify the hazard type.": ["Markahan ang mga lokasyon ng panganib sa mapa ng residente. Tinutukoy ng mga kulay ng marker ang uri ng panganib.", "Markahi an mga lokasyon han peligro ha mapa han residente. Iginpapakilala han mga kolor han marker an klase han peligro."],
    "Flood thresholds, monitoring windows, and notification preferences.": ["Mga threshold ng baha, panahon ng pagsubaybay, at kagustuhan sa notification.", "Mga threshold han baha, mga panahon han pagbantay, ngan mga karuyag ha notification."],
    "MDRRMO Dulag · Public notices": ["MDRRMO Dulag · Mga pampublikong pabatid", "MDRRMO Dulag · Pampubliko nga mga pahibaro"],
    "Announcements and flood advisories": ["Mga anunsyo at advisory sa baha", "Mga pahibaro ngan advisory ha baha"],
    "Official notices for residents near Daguitan Bridge. Check live river status, then follow MDRRMO guidance when an advisory is active.": ["Mga opisyal na pabatid para sa mga residenteng malapit sa Daguitan Bridge. Tingnan ang live na kalagayan ng ilog at sundin ang gabay ng MDRRMO kapag may aktibong advisory.", "Opisyal nga mga pahibaro para ha mga residente hirani ha Daguitan Bridge. Kitaa an live nga kahimtang han salog ngan sunda an giya han MDRRMO kon may aktibo nga advisory."],
    "Browse notices": ["Tingnan ang mga pabatid", "Kitaa an mga pahibaro"],
    "Follow on Facebook": ["Sundan sa Facebook", "Sunda ha Facebook"],
    "Published announcements": ["Mga nailathalang anunsyo", "Mga nailathala nga pahibaro"],
    "Municipality-wide advisories posted by MDRRMO Dulag for residents.": ["Mga advisory para sa buong munisipalidad na inilathala ng MDRRMO Dulag para sa mga residente.", "Mga advisory para ha bug-os nga munisipyo nga iginpublikar han MDRRMO Dulag para ha mga residente."],
    "notices": ["mga pabatid", "mga pahibaro"],
    "Announcement search and filters": ["Paghahanap at mga filter ng anunsyo", "Pamiling ngan mga filter han pahibaro"],
    "Search announcements": ["Maghanap ng mga anunsyo", "Pamiling hin mga pahibaro"],
    "Filter announcements by severity": ["I-filter ang mga anunsyo ayon sa tindi", "I-filter an mga pahibaro sumala ha kagrabe"],
    "All": ["Lahat", "Ngatanan"],
    "Emergency": ["Emergency", "Emerhensya"],
    "Advisory": ["Advisory", "Pahibaro"],
    "Information": ["Impormasyon", "Impormasyon"],
    "Sort": ["Pagbukud-bukurin", "Pag-ayuson"],
    "Oldest first": ["Pinakaluma muna", "Pinakadaan anay"],
    "Published announcement notices": ["Mga nailathalang pabatid", "Mga nailathala nga pahibaro"],
    "Municipality-wide": ["Buong munisipalidad", "Bug-os nga munisipyo"],
    "If an advisory is active": ["Kung may aktibong advisory", "Kon may aktibo nga advisory"],
    "Prepare and monitor": ["Maghanda at magmonitor", "Mag-andam ngan magbantay"],
    "Preparedness and monitoring are required. Barangay announcements should be made through loudspeakers.": ["Kailangan ang paghahanda at pagsubaybay. Dapat mag-anunsyo ang barangay sa pamamagitan ng mga loudspeaker.", "Kinahanglan an pag-andam ngan pagbantay. Kinahanglan magpahibaro an barangay pinaagi hin mga loudspeaker."],
    "Households in flood-prone areas should evacuate pre-emptively. Barangay announcements should be made through loudspeakers.": ["Dapat lumikas nang maaga ang mga sambahayang nasa lugar na binabaha. Dapat mag-anunsyo ang barangay sa pamamagitan ng mga loudspeaker.", "Kinahanglan bumakwit hin temprano an mga panimalay ha mga lugar nga nababaha. Kinahanglan magpahibaro an barangay pinaagi hin mga loudspeaker."],
    "Keep these contacts handy": ["Ihanda ang mga contact na ito", "Andama ini nga mga contact"],
    "Recent official posts from MDRRMO Dulag appear below. If Facebook does not load the timeline, use the link above to view the posts.": ["Nasa ibaba ang mga kamakailang opisyal na post ng MDRRMO Dulag. Kung hindi mag-load ang timeline ng Facebook, gamitin ang link sa itaas upang makita ang mga post.", "Aada ha ubos an bag-o nga opisyal nga mga post han MDRRMO Dulag. Kon diri mag-load an timeline han Facebook, gamita an link ha igbaw basi makita an mga post."],
    "MDRRMO Dulag · Official Facebook": ["MDRRMO Dulag · Opisyal na Facebook", "MDRRMO Dulag · Opisyal nga Facebook"],
    "View posts on Facebook": ["Tingnan ang mga post sa Facebook", "Kitaa an mga post ha Facebook"],
    "Official source · PAGASA": ["Opisyal na sanggunian · PAGASA", "Opisyal nga source · PAGASA"],
    "Flood information": ["Impormasyon tungkol sa baha", "Impormasyon mahitungod han baha"],
    "Check official flood forecasts, warnings, and safety information from the Philippine Atmospheric, Geophysical and Astronomical Services Administration.": ["Tingnan ang mga opisyal na pagtataya sa baha, babala, at impormasyon sa kaligtasan mula sa Philippine Atmospheric, Geophysical and Astronomical Services Administration.", "Kitaa an opisyal nga mga tagna ha baha, pahibaro, ngan impormasyon ha kaluwasan tikang ha Philippine Atmospheric, Geophysical and Astronomical Services Administration."],
    "PAGASA flood information includes": ["Kasama sa impormasyon ng PAGASA tungkol sa baha ang", "Upod ha impormasyon han PAGASA mahitungod han baha an"],
    "Flood forecasts": ["Mga pagtataya sa baha", "Mga tagna ha baha"],
    "Warnings": ["Mga babala", "Mga pahibaro"],
    "Safety updates": ["Mga update sa kaligtasan", "Mga update ha kaluwasan"],
    "Visit PAGASA flood information": ["Bisitahin ang impormasyon ng PAGASA tungkol sa baha", "Kitaa an impormasyon han PAGASA mahitungod han baha"],
    "Official PAGASA information opens in a new tab.": ["Magbubukas sa bagong tab ang opisyal na impormasyon ng PAGASA.", "Mabubuksan ha bag-o nga tab an opisyal nga impormasyon han PAGASA."],
    "About the System": ["Tungkol sa Sistema", "Mahitungod han Sistema"],
    "System overview": ["Pangkalahatang-ideya ng sistema", "Kabilogan han sistema"],
    "A localized IoT-based river water-level monitoring and early-warning prototype for Daguitan Bridge, Dulag, Leyte.": ["Isang lokal na prototype na gumagamit ng IoT para subaybayan ang taas ng tubig sa ilog at magbigay ng maagang babala sa Daguitan Bridge, Dulag, Leyte.", "Lokal nga prototype nga nakabase ha IoT para bantayan an kahitaas han tubig ha salog ngan maghatag hin temprano nga pahibaro ha Daguitan Bridge, Dulag, Leyte."],
    "Flood advisories": ["Mga advisory sa baha", "Mga advisory ha baha"],
    "A clearer view of river conditions": ["Mas malinaw na pagtingin sa kondisyon ng ilog", "Mas klaro nga pagtan-aw ha kahimtang han salog"],
    "Purpose": ["Layunin", "Katuyoan"],
    "The system is designed to help MDRRMO personnel and residents follow changing water levels near Daguitan Bridge and find timely official guidance. A field sensor sends measurements to a monitoring platform, where current status and supporting context can be viewed.": ["Dinisenyo ang sistema upang tulungan ang mga kawani ng MDRRMO at residente na subaybayan ang pagbabago ng taas ng tubig malapit sa Daguitan Bridge at makita ang napapanahong opisyal na gabay. Nagpapadala ang sensor ng mga sukat sa platform ng pagsubaybay kung saan makikita ang kasalukuyang status at kaugnay na impormasyon.", "Gindisenyo an sistema basi buligan an mga kawani han MDRRMO ngan mga residente ha pagbantay han nagbabag-o nga kahitaas han tubig hirani ha Daguitan Bridge ngan ha pagkuha hin napapanahon nga opisyal nga giya. Nagpapadara an sensor hin mga sukat ha platform han pagbantay diin makikita an yana nga kahimtang ngan iba pa nga impormasyon."],
    "It is a localized working prototype for community flood awareness, not a replacement for MDRRMO direction or on-the-ground emergency response.": ["Isa itong lokal na gumaganang prototype para sa kamalayan ng komunidad tungkol sa baha, hindi kapalit ng mga tagubilin ng MDRRMO o aktuwal na pagtugon sa emergency.", "Lokal ini nga nagios nga prototype para ha kahibaro han komunidad mahitungod han baha, diri kasaliwan han mga sugo han MDRRMO o aktuwal nga pagbaton ha emerhensya."],
    "System summary": ["Buod ng sistema", "Sumaryo han sistema"],
    "Monitoring site": ["Lugar na sinusubaybayan", "Lugar nga ginbabantayan"],
    "Primary measurement": ["Pangunahing pagsukat", "Pangunahon nga sukat"],
    "River water level": ["Taas ng tubig sa ilog", "Kahitaas han tubig ha salog"],
    "Lead stakeholder": ["Pangunahing katuwang", "Pangunahon nga kaapi"],
    "Project stage": ["Yugto ng proyekto", "Yugto han proyekto"],
    "Working prototype": ["Gumaganang prototype", "Nagios nga prototype"],
    "Office organization": ["Organisasyon ng tanggapan", "Organisasyon han opisina"],
    "Leadership, divisions, and functional teams supporting disaster risk reduction and emergency response in Dulag.": ["Pamunuan, mga dibisyon, at pangkat na sumusuporta sa pagbabawas ng panganib sa sakuna at pagtugon sa emergency sa Dulag.", "Pagdumara, mga dibisyon, ngan mga team nga nasuporta ha pagminus han peligro ha kalamidad ngan pagbaton ha emerhensya ha Dulag."],
    "MDRRMO Dulag organizational chart": ["Tsart ng organisasyon ng MDRRMO Dulag", "Tsart han organisasyon han MDRRMO Dulag"],
    "Local Chief Executive": ["Punong Ehekutibo ng Lokal na Pamahalaan", "Punong Ehekutibo han Lokal nga Gobyerno"],
    "Municipal Mayor": ["Alkalde ng Munisipalidad", "Alkalde han Munisipyo"],
    "Office Head": ["Pinuno ng Tanggapan", "Pinuno han Opisina"],
    "Municipal Government Department Head I": ["Pinuno I ng Kagawaran ng Pamahalaang Munisipal", "Pinuno I han Departamento han Gobyerno han Munisipyo"],
    "Division Lead": ["Pinuno ng Dibisyon", "Pinuno han Dibisyon"],
    "Administrative & Training": ["Administrasyon at Pagsasanay", "Administrasyon ngan Pagsanay"],
    "Administrative Section": ["Yunit ng Administrasyon", "Seksyon han Administrasyon"],
    "Provides administrative support and maintains office records and property.": ["Nagbibigay ng suportang administratibo at nagpapanatili ng mga rekord at ari-arian ng tanggapan.", "Naghatag hin suporta ha administrasyon ngan nagtitipig han mga rekord ngan panag-iya han opisina."],
    "Information, Education & Training Section": ["Yunit ng Impormasyon, Edukasyon at Pagsasanay", "Seksyon han Impormasyon, Edukasyon ngan Pagsanay"],
    "Conducts training and information and education campaigns.": ["Nagsasagawa ng pagsasanay at mga kampanya sa impormasyon at edukasyon.", "Nagpapatuman hin pagbansay ngan mga kampanya ha impormasyon ngan edukasyon."],
    "Research & Planning": ["Pananaliksik at Pagpaplano", "Panukiduki ngan Pagplano"],
    "Hydromet Section": ["Yunit ng Hydromet", "Seksyon han Hydromet"],
    "Installs and maintains hydrometeorological stations and warning systems.": ["Nagkakabit at nagpapanatili ng mga istasyong hydrometeorological at sistema ng babala.", "Nag-i-install ngan nagme-maintain hin mga estasyon nga hydrometeorological ngan mga sistema han pahibaro."],
    "Planning Section": ["Yunit ng Pagpaplano", "Seksyon han Pagplano"],
    "Prepares and supports implementation of local disaster risk reduction plans.": ["Naghahanda at sumusuporta sa pagpapatupad ng mga lokal na plano sa pagbabawas ng panganib sa sakuna.", "Naghahanda ngan nasuporta ha pagpatuman han lokal nga mga plano para ha pagminus han peligro ha kalamidad."],
    "Operations & Warning": ["Operasyon at Babala", "Operasyon ngan Pahibaro"],
    "Flood & Early Warning Section": ["Yunit ng Baha at Maagang Babala", "Seksyon han Baha ngan Temprano nga Pahibaro"],
    "Communicates warnings to barangays.": ["Nagpaparating ng mga babala sa mga barangay.", "Nagpapahibaro ha mga barangay."],
    "Alpha, Bravo & Charlie Teams": ["Mga Pangkat Alpha, Bravo at Charlie", "Mga Team Alpha, Bravo ngan Charlie"],
    "Conducts search, rescue, and retrieval operations.": ["Nagsasagawa ng mga operasyon sa paghahanap, pagsagip, at pagkuha.", "Nagpapatuman hin mga operasyon ha pamiling, pagtalwas, ngan pagkuha."],
    "Development team": ["Pangkat ng mga Tagapagpaunlad", "Grupo han mga Parahimo"],
    "Project team": ["Pangkat ng Proyekto", "Team han Proyekto"],
    "The people who designed and developed Daguitan Flood Monitor.": ["Ang mga taong nagdisenyo at bumuo ng Daguitan Flood Monitor.", "An mga tawo nga nagdisenyo ngan naghimo han Daguitan Flood Monitor."],
    "From river reading to public notice": ["Mula sa pagsukat ng ilog hanggang sa pampublikong pabatid", "Tikang ha pagsukot han salog tubtob ha pampubliko nga pahibaro"],
    "Monitoring process": ["Proseso ng pagsubaybay", "Proseso han pagbantay"],
    "Each stage helps turn a field measurement into information people can use.": ["Tumutulong ang bawat yugto na gawing kapaki-pakinabang na impormasyon ang mga sukat mula sa field.", "An tagsa nga yugto nabulig paghimo hin mapulsanon nga impormasyon tikang ha mga sukat ha field."],
    "Measure": ["Sukatin", "Sukta"],
    "A solar-powered ESP32 station with rechargeable battery backup uses a waterproof ultrasonic sensor to measure distance to the river surface.": ["Gumagamit ang solar-powered na ESP32 station na may rechargeable battery backup ng waterproof ultrasonic sensor upang sukatin ang layo sa ibabaw ng ilog.", "Nagamit an solar-powered nga ESP32 station nga may rechargeable battery backup hin waterproof nga ultrasonic sensor basi sukton an kahirayo ha igbaw han salog."],
    "Validate": ["Patunayan", "Kumpirmaha"],
    "Readings are checked and converted into a river water-level measurement before display.": ["Sinusuri at ginagawang sukat ng taas ng tubig sa ilog ang mga reading bago ipakita.", "Ginsususi ngan ginhihimo nga sukat han kahitaas han tubig ha salog an mga reading antes ipakita."],
    "Classify": ["Uriin", "Klasipikaha"],
    "Validated water level is compared with configured thresholds to determine the Green, Yellow, or Red status.": ["Inihahambing ang napatunayang taas ng tubig sa mga itinakdang threshold upang matukoy ang status na Green, Yellow, o Red.", "Ikinukumpara an napamatud-an nga kahitaas han tubig ha gintakda nga mga threshold basi hibaroan an status nga Green, Yellow, o Red."],
    "Inform": ["Ipaalam", "Ipahibaro"],
    "The dashboard and resident-facing channels present current status and official advisory information.": ["Ipinapakita ng dashboard at mga channel para sa residente ang kasalukuyang status at opisyal na impormasyon ng advisory.", "Iginpapakita han dashboard ngan mga channel para ha residente an yana nga kahimtang ngan opisyal nga impormasyon han advisory."],
    "Monitoring, context, and communication": ["Pagsubaybay, konteksto, at komunikasyon", "Pagbantay, konteksto, ngan komunikasyon"],
    "What it provides": ["Mga serbisyong ibinibigay", "Mga serbisyo nga iginhahatag"],
    "Live monitoring": ["Live na pagsubaybay", "Live nga pagbantay"],
    "The public monitor and MDRRMO dashboard show water level and warning status. Trend, rate of rise, and estimated time-to-threshold are supporting indicators.": ["Ipinapakita ng pampublikong monitor at dashboard ng MDRRMO ang taas ng tubig at status ng babala. Mga pantulong na palatandaan ang trend, bilis ng pagtaas, at tinatayang oras bago maabot ang threshold.", "Iginpapakita han pampubliko nga monitor ngan dashboard han MDRRMO an kahitaas han tubig ngan kahimtang han pahibaro. Mga dugang nga timailhan an trend, kadasig han pagsaka, ngan ginbanabana nga oras antes maabot an threshold."],
    "Resident information": ["Impormasyon para sa residente", "Impormasyon para ha residente"],
    "The resident web app provides access to monitoring information and published advisories. The wider warning design includes push and SMS notification options, plus a community warning speaker when configured.": ["Nagbibigay ang resident web app ng access sa impormasyon ng pagsubaybay at mga nailathalang advisory. Kasama sa mas malawak na disenyo ng babala ang push at SMS notification, pati community warning speaker kapag naka-configure.", "Naghatag an resident web app hin access ha impormasyon han pagbantay ngan mga nailathala nga advisory. Upod ha mas haluag nga disenyo han pahibaro an push ngan SMS notification, pati community warning speaker kon iginkonpigur."],
    "Local and cloud records": ["Mga lokal at cloud na rekord", "Mga lokal ngan cloud nga rekord"],
    "Local storage supports continued recording during connectivity interruptions, with cloud synchronization when a connection is available.": ["Sinusuportahan ng lokal na storage ang tuloy-tuloy na pagtatala kapag napuputol ang koneksiyon, at nagsi-sync sa cloud kapag may koneksiyon.", "Nasuporta an lokal nga storage ha padayon nga pagrekord kon nawawara an koneksyon, ngan nag-si-sync ha cloud kon may koneksyon."],
    "How to interpret the information": ["Paano unawain ang impormasyon", "Paonan-o sabuton an impormasyon"],
    "Warning classification is based on validated river water level and configured thresholds. Weather information is supplementary; weather, trend, rate of rise, and estimated time-to-threshold do not set the Green, Yellow, or Red classification.": ["Batay ang klasipikasyon ng babala sa napatunayang taas ng tubig sa ilog at mga itinakdang threshold. Karagdagang impormasyon lamang ang lagay ng panahon; hindi nito, ng trend, bilis ng pagtaas, o tinatayang oras bago ang threshold itinatakda ang klasipikasyong Green, Yellow, o Red.", "Nakasandig an klasipikasyon han pahibaro ha napamatud-an nga kahitaas han tubig ha salog ngan gintakda nga mga threshold. Dugang la nga impormasyon an panahon; diri ini, an trend, kadasig han pagsaka, o ginbanabana nga oras tubtob ha threshold an nagtatakda han klasipikasyon nga Green, Yellow, o Red."],
    "This prototype does not guarantee flood prediction. Thresholds require confirmation with MDRRMO, and residents should always follow official instructions and local emergency guidance.": ["Hindi ginagarantiyahan ng prototype na ito ang prediksyon ng baha. Kailangang kumpirmahin sa MDRRMO ang mga threshold, at dapat laging sundin ng mga residente ang opisyal na tagubilin at lokal na gabay sa emergency.", "Diri naggagarantiya ini nga prototype hin tagna han baha. Kinahanglan kumpirmahon ha MDRRMO an mga threshold, ngan kinahanglan pirme sundon han mga residente an opisyal nga mga sugo ngan lokal nga giya ha emerhensya."],
    "Explore the monitoring system": ["Tuklasin ang sistema ng pagsubaybay", "Usisaha an sistema han pagbantay"],
    "Follow current conditions": ["Subaybayan ang kasalukuyang kondisyon", "Bantayi an yana nga kahimtang"],
    "View the latest monitor status or check published advisories.": ["Tingnan ang pinakabagong status ng monitor o mga nailathalang advisory.", "Kitaa an pinakabag-o nga kahimtang han monitor o usisaha an mga nailathala nga advisory."],
    "Live monitor": ["Live na monitor", "Live nga monitor"],
    "Republic of the Philippines · Municipality of Dulag, Leyte": ["Republic of the Philippines · Municipality of Dulag, Leyte", "Republic of the Philippines · Municipality of Dulag, Leyte"],
    "Municipal Disaster Risk Reduction and Management Office": ["Municipal Disaster Risk Reduction and Management Office", "Municipal Disaster Risk Reduction and Management Office"],
    "Republic of the Philippines · Dulag, Leyte": ["Republika ng Pilipinas · Dulag, Leyte", "Republika han Pilipinas · Dulag, Leyte"],
    "MDRRMO Dulag · System overview": ["MDRRMO Dulag · Pangkalahatang-ideya ng sistema", "MDRRMO Dulag · Kabilogan han sistema"],
    "Resident dashboard · Daguitan Bridge": ["Dashboard ng residente · Daguitan Bridge", "Dashboard han residente · Daguitan Bridge"],
    "Welcome back,": ["Maligayang pagbabalik,", "Maupay nga pagbalik,"],
    "Your local flood and safety updates, all in one place. Review the latest station report and official advisories before making decisions.": ["Nasa iisang lugar ang mga lokal na update tungkol sa baha at kaligtasan. Suriin ang pinakabagong ulat ng istasyon at mga opisyal na advisory bago magpasya.", "Aadi ha usa nga lugar an lokal nga mga update mahitungod han baha ngan kahilwasan. Usisaha an pinakabag-o nga report han estasyon ngan opisyal nga mga pahibaro antes magdesisyon."],
    "View locations and directions": ["Tingnan ang mga lokasyon at direksyon", "Kitaa an mga lokasyon ngan direksyon"],
    "Review your preparedness checklist": ["Suriin ang checklist ng iyong kahandaan", "Usisaha an checklist han imo pag-andam"],
    "Available offline after first visit": ["Magagamit offline pagkatapos ng unang pagbisita", "Magagamit bisan waray koneksyon katapos han siyahan nga pagbisita"],
    "Call listed contact": ["Tawagan ang nakalistang contact", "Tawagi an nakalista nga contact"],
    "Latest Alerts": ["Pinakabagong mga babala", "Pinakabag-o nga mga pahibaro"],
    "View full alert": ["Tingnan ang buong babala", "Kitaa an bug-os nga pahibaro"],
    "Community notice": ["Pabatid ng komunidad", "Pahibaro han komunidad"],
    "Station overview": ["Pangkalahatang-ideya ng istasyon", "Kabilogan han estasyon"],
    "Alert Status & Trends": ["Status at mga trend ng babala", "Kahimtang ngan mga trend han pahibaro"],
    "Color-coded alert status and trend indicators. Status refreshes automatically while the station is online.": ["May kulay ang status ng babala at mga pananda ng trend. Awtomatikong nag-a-update ang status kapag online ang istasyon.", "May kolor an kahimtang han pahibaro ngan mga timailhan han trend. Awtomatiko nga nag-a-update an kahimtang kon online an estasyon."],
    "Hazards & Evacuation Areas": ["Mga panganib at lugar ng paglikas", "Mga peligro ngan lugar han pagbakwit"],
    "Dulag safety map": ["Mapa ng kaligtasan ng Dulag", "Mapa han kahilwasan han Dulag"],
    "Browse listed centers, get directions, and call the listed contact before traveling. Follow the evacuation center assigned by barangay officials.": ["Tingnan ang mga nakalistang sentro ng paglikas, kumuha ng direksyon, at tawagan ang nakalistang contact bago bumiyahe. Sundin ang sentrong itinalaga ng mga opisyal ng barangay.", "Kitaa an nakalista nga mga sentro han pagbakwit, kuhaa an direksyon, ngan tawagi an nakalista nga contact antes bumiyahe. Sunda an sentro nga igintoka han mga opisyal han barangay."],
    "Featured listed center": ["Tampok na nakalistang sentro", "Tampok nga nakalista nga sentro"],
    "Availability not live": ["Hindi real-time ang availability", "Diri live an pagkaada"],
    "Availability is not updated live. Call the listed contact and follow the center assigned by barangay officials.": ["Hindi real-time na ina-update ang availability. Tawagan ang nakalistang contact at sundin ang sentrong itinalaga ng mga opisyal ng barangay.", "Diri live nga gin-a-update an pagkaada. Tawagi an nakalista nga contact ngan sundon an sentro nga igintoka han mga opisyal han barangay."],
    "Area overview · Dulag, Leyte": ["Pangkalahatang-ideya ng lugar · Dulag, Leyte", "Kabilogan han lugar · Dulag, Leyte"],
    "Hazards & evacuation centers": ["Mga panganib at sentro ng paglikas", "Mga peligro ngan mga sentro han pagbakwit"],
    "Explore reported hazards and listed evacuation centers across Dulag. Choose a map marker for its location details.": ["Tingnan ang mga iniulat na panganib at nakalistang sentro ng paglikas sa Dulag. Pumili ng pananda sa mapa upang makita ang mga detalye ng lokasyon.", "Usisaha an mga ginsumat nga peligro ngan nakalista nga mga sentro han pagbakwit ha Dulag. Pagpili hin marka ha mapa basi makita an mga detalye han lokasyon."],
    "Select a category to show only matching map features.": ["Pumili ng kategorya upang iyon lamang na mga elemento ng mapa ang ipakita.", "Pagpili hin kategorya basi ito la nga mga bahin han mapa an ipakita."],
    "All map features": ["Lahat ng elemento ng mapa", "Ngatanan nga bahin han mapa"],
    "Dulag boundary": ["Hangganan ng Dulag", "Utlanan han Dulag"],
    "Official hazard overlays": ["Mga opisyal na overlay ng panganib", "Opisyal nga mga overlay han peligro"],
    "Optional reference layers from the Mines and Geosciences Bureau. They show susceptibility, not live conditions or official warnings.": ["Opsyonal na mga reference layer mula sa Mines and Geosciences Bureau. Ipinapakita ng mga ito ang pagiging bulnerable, hindi ang kasalukuyang kondisyon o mga opisyal na babala.", "Opsyonal nga mga reference layer tikang ha Mines and Geosciences Bureau. Iginpapakita hini an posibilidad hin peligro, diri an yana nga kahimtang o opisyal nga mga pahibaro."],
    "Flood susceptibility (MGB)": ["Pagiging bulnerable sa baha (MGB)", "Posibilidad hin peligro ha baha (MGB)"],
    "Rain-induced landslide susceptibility (MGB)": ["Pagiging bulnerable sa pagguho ng lupa dahil sa ulan (MGB)", "Posibilidad hin peligro hin landslide tungod han uran (MGB)"],
    "Open HazardHunterPH": ["Buksan ang HazardHunterPH", "Abrihi an HazardHunterPH"],
    "Official hazard map overlays are off.": ["Naka-off ang mga overlay ng opisyal na mapa ng panganib.", "Nakapatay an opisyal nga mga overlay han mapa han peligro."],
    "Loading official hazard map tiles...": ["Nilo-load ang mga tile ng opisyal na mapa ng panganib...", "Ginkakarga an mga tile han opisyal nga mapa han peligro..."],
    "Official hazard map overlay loaded.": ["Na-load na ang overlay ng opisyal na mapa ng panganib.", "Na-load na an overlay han opisyal nga mapa han peligro."],
    "Could not load the official hazard map. Check your connection and try again.": ["Hindi ma-load ang opisyal na mapa ng panganib. Tingnan ang koneksyon at subukan muli.", "Diri ma-load an opisyal nga mapa han peligro. Susiha an koneksyon ngan sarihi utro."],
    "Official hazard map overlay is off.": ["Naka-off ang overlay ng opisyal na mapa ng panganib.", "Nakapatay an overlay han opisyal nga mapa han peligro."],
    "Choose a key to filter pins. Select All map features to reset; open a marker for details.": ["Pumili ng kategorya upang salain ang mga pin. Piliin ang Lahat ng elemento ng mapa upang i-reset; buksan ang marker para sa mga detalye.", "Pagpili hin kategorya basi salaan an mga pin. Pagpili hin Ngatanan nga bahin han mapa basi i-reset; abrihi an marka para ha mga detalye."],
    "Choose the map view that works best for you.": ["Piliin ang view ng mapa na pinakamainam para sa iyo.", "Pagpili han view han mapa nga pinakamaopay para ha imo."],
    "Map is optional. Search and choose a location from the list below if map tiles are slow or unavailable.": ["Opsyonal ang mapa. Maghanap at pumili ng lokasyon sa listahan sa ibaba kung mabagal o hindi available ang mga tile ng mapa.", "Opsyonal an mapa. Pamiling ngan pagpili hin lokasyon ha lista ha ubos kon mahinay o diri available an mga tile han mapa."],
    "MDRRMO directory": ["Direktoryo ng MDRRMO", "Direktoryo han MDRRMO"],
    "Evacuation center locations": ["Mga lokasyon ng sentro ng paglikas", "Mga lokasyon han sentro han pagbakwit"],
    "Availability and capacity are not updated live. Confirm with the listed contact and follow your barangay’s assigned center.": ["Hindi real-time na ina-update ang availability at kapasidad. Kumpirmahin sa nakalistang contact at sundin ang itinalagang sentro ng iyong barangay.", "Diri live nga gin-a-update an pagkaada ngan kapasidad. Kumpirmaha ha nakalista nga contact ngan sundon an igintoka nga sentro han iyo barangay."],
    "Reports are reviewed by MDRRMO and may not receive an immediate response. For emergencies, follow official emergency instructions and contact local responders directly.": ["Sinusuri ng MDRRMO ang mga ulat ngunit maaaring hindi agad makatanggap ng tugon. Sa emerhensiya, sundin ang mga opisyal na tagubilin at direktang makipag-ugnayan sa mga lokal na rumesponde.", "Ginsususi han MDRRMO an mga report ngan bangin diri dayon makakarawat hin baton. Ha emerhensya, sundon an opisyal nga mga instruksyon ngan direktang kontaka an lokal nga mga responder."],
    "JPEG, PNG, or WebP; maximum 3 MB. Avoid including identifiable people if possible.": ["JPEG, PNG, o WebP; hanggang 3 MB. Iwasang magsama ng mga taong makikilala kung maaari.", "JPEG, PNG, o WebP; tubtob 3 MB. Likayi an paglakip hin mga tawo nga makikilala kon mahimo."],
    "Your submissions": ["Mga isinumite mo", "Imo mga iginpasa"],
    "Track your reports": ["Subaybayan ang iyong mga ulat", "Bantayi an imo mga report"],
    "Status and MDRRMO follow-up updates appear here.": ["Dito lalabas ang status at mga follow-up na update ng MDRRMO.", "Didi makikita an kahimtang ngan mga follow-up nga update han MDRRMO."],
    "No reports yet": ["Wala pang mga ulat", "Waray pa mga report"],
    "Once you submit a report, its current status and any MDRRMO follow-up will appear here.": ["Pagkatapos mong magsumite ng ulat, dito lalabas ang kasalukuyang status nito at anumang follow-up ng MDRRMO.", "Katapos mo magpasa hin report, makikita dinhi an yana nga kahimtang ngan bisan ano nga follow-up han MDRRMO."],
    "View submitted photo": ["Tingnan ang isinumiteng larawan", "Kitaa an iginpasa nga retrato"],
    "MDRRMO follow-up": ["Follow-up ng MDRRMO", "Follow-up han MDRRMO"],
    "Manage your resident account details, profile photo or avatar, contact number, and password in one place.": ["Pamahalaan sa iisang lugar ang mga detalye ng iyong resident account, larawan o avatar sa profile, contact number, at password.", "Pagdumara ha usa nga lugar han mga detalye han imo resident account, retrato o avatar han profile, contact number, ngan password."],
    "Your account": ["Iyong account", "Imo account"],
    "Profile picture": ["Larawan sa profile", "Retrato han profile"],
    "Choose an illustrated avatar or upload a personal photo. Your profile picture appears throughout the resident portal.": ["Pumili ng iginuhit na avatar o mag-upload ng personal na larawan. Lalabas ang larawan mo sa buong resident portal.", "Pagpili hin igindrowing nga avatar o mag-upload hin personal nga retrato. Makikita an imo retrato ha bug-os nga resident portal."],
    "Illustrated avatars": ["Mga iginuhit na avatar", "Mga igindrowing nga avatar"],
    "Select a portrait for your resident account.": ["Pumili ng larawan para sa iyong resident account.", "Pagpili hin retrato para ha imo resident account."],
    "Personal photo": ["Personal na larawan", "Personal nga retrato"],
    "Upload your own": ["Mag-upload ng sarili mong larawan", "Mag-upload han imo kalugaringon"],
    "Use a clear, recognizable photo of yourself.": ["Gumamit ng malinaw at madaling makilalang larawan mo.", "Gumamit hin matin-aw ngan masayon makilala nga retrato mo."],
    "JPG, PNG, or WebP · Up to 3 MB": ["JPG, PNG, o WebP · Hanggang 3 MB", "JPG, PNG, o WebP · Tubtob 3 MB"],
    "Your original image is kept as-is and can be changed anytime.": ["Pinananatili ang orihinal mong larawan at maaari mo itong palitan anumang oras.", "Gintitipigan an orihinal mo nga retrato ngan mahimo mo ini liwanan bisan san-o."],
    "Personal information": ["Personal na impormasyon", "Personal nga impormasyon"],
    "Contact details": ["Mga detalye ng contact", "Mga detalye han contact"],
    "Used for important emergency contact.": ["Ginagamit para sa mahahalagang contact sa emerhensiya.", "Ginagamit para ha importante nga contact ha emerhensya."],
    "Use 09 followed by 9 digits. You may leave this blank.": ["Gamitin ang 09 na sinusundan ng 9 na digit. Maaari mo itong iwang blangko.", "Gumamit hin 09 nga sinusundan hin 9 nga digit. Mahimo mo ini bayaan nga waray sulod."],
    "Prepare your Go Bag": ["Ihanda ang iyong Go Bag", "Andama an imo Go Bag"],
    "IDs, certificates, contacts, and cash.": ["Mga ID, sertipiko, contact, at pera.", "Mga ID, sertipiko, contact, ngan kwarta."],
    "Valid IDs and certificates": ["Mga valid na ID at sertipiko", "Mga balido nga ID ngan sertipiko"],
    "Medicines list and emergency contacts": ["Listahan ng mga gamot at contact sa emerhensiya", "Lista han mga medisina ngan contact ha emerhensya"],
    "Cash in a waterproof pouch": ["Pera sa supot na hindi pinapasok ng tubig", "Kwarta ha supot nga diri nasusudlan hin tubig"],
    "Water and food": ["Tubig at pagkain", "Tubig ngan pagkaon"],
    "Water, food, and basic utensils.": ["Tubig, pagkain, at mga pangunahing kagamitan.", "Tubig, pagkaon, ngan importante nga mga gamit."],
    "Drinking water": ["Inuming tubig", "Mainom nga tubig"],
    "Ready-to-eat food": ["Pagkaing handa nang kainin", "Pagkaon nga andam na kaunon"],
    "Manual can opener and utensils": ["Manwal na pambukas ng lata at mga kubyertos", "Manwal nga pang-abri hin lata ngan mga kubyertos"],
    "Light and power": ["Ilaw at kuryente", "Kahayag ngan kuryente"],
    "Light, charging, and signaling items.": ["Mga gamit para sa ilaw, pag-charge, at pagbibigay-senyas.", "Mga gamit para ha kahayag, pag-charge, ngan pagsenyas."],
    "Flashlight and spare batteries": ["Flashlight at ekstrang baterya", "Flashlight ngan ekstra nga mga baterya"],
    "Power bank and charging cable": ["Power bank at cable para sa pag-charge", "Power bank ngan cable para ha pag-charge"],
    "Health and clothing": ["Kalusugan at damit", "Kahimsog ngan bado"],
    "Medicines, hygiene, and warm clothing.": ["Mga gamot, gamit sa kalinisan, at maiinit na damit.", "Mga medisina, gamit ha kalimpyo, ngan mapaso nga bado."],
    "Prescription medicines and first aid": ["Mga iniresetang gamot at pangunang lunas", "Mga medisina nga iginreseta ngan siyahan nga bulig"],
    "Flood response guide": ["Gabay sa pagtugon sa baha", "Giya ha pagbaton ha baha"],
    "What to do at each warning level": ["Ano ang gagawin sa bawat antas ng babala", "Ano an bubuhaton ha tagsa nga Alert Level"],
    "Start with the latest monitor status, then follow instructions from MDRRMO and your barangay.": ["Tingnan muna ang pinakabagong status ng monitor, pagkatapos ay sundin ang mga tagubilin ng MDRRMO at ng iyong barangay.", "Siyahan usisaha an pinakabag-o nga kahimtang han monitor, katapos sundon an mga instruksyon han MDRRMO ngan han iyo barangay."],
    "Most recent monitor level": ["Pinakabagong antas ng monitor", "Pinakabag-o nga Alert Level han monitor"],
    "Refresh status": ["I-refresh ang status", "I-refresh an kahimtang"],
    "Monitor readings are for awareness and do not replace official evacuation orders. If readings are unavailable or delayed, use official announcements and contact local officials for guidance.": ["Para sa kaalaman lamang ang mga reading ng monitor at hindi kapalit ng mga opisyal na utos sa paglikas. Kung walang reading o delayed ito, sumangguni sa mga opisyal na anunsyo at makipag-ugnayan sa mga lokal na opisyal.", "Para la ha kahibaro an mga reading han monitor ngan diri kasaliwan han opisyal nga mga sugo ha pagbakwit. Kon waray o nadedelay an mga reading, gamita an opisyal nga mga pahibaro ngan kontaka an lokal nga mga opisyal para hin giya."],
    "Preparedness and monitoring are required": ["Kailangan ang kahandaan at patuloy na pagsubaybay", "Kinahanglan an pag-andam ngan padayon nga pagbantay"],
    "Monitor the dashboard and official announcements regularly.": ["Regular na subaybayan ang dashboard at mga opisyal na anunsyo.", "Regular nga bantayi an dashboard ngan opisyal nga mga pahibaro."],
    "Keep your Go Bag, essential medicines, documents, and evacuation route ready.": ["Ihanda ang iyong Go Bag, mahahalagang gamot, dokumento, at ruta ng paglikas.", "Andama an imo Go Bag, importante nga mga medisina, dokumento, ngan ruta han pagbakwit."],
    "Pre-emptive evacuation is required in flood-prone areas": ["Kailangan ang maagang paglikas sa mga lugar na binabaha", "Kinahanglan an temprano nga pagbakwit ha mga lugar nga nababaha"],
    "Households in flood-prone areas should evacuate pre-emptively.": ["Dapat maagang lumikas ang mga sambahayan sa mga lugar na binabaha.", "Angay bumakwit hin temprano an mga panimalay ha mga lugar nga nababaha."],
    "Follow evacuation routes and instructions from authorized local officials.": ["Sundin ang mga ruta ng paglikas at tagubilin ng mga awtorisadong lokal na opisyal.", "Sunda an mga ruta han pagbakwit ngan mga instruksyon han awtorisado nga lokal nga mga opisyal."],
    "MDRRMO response actions": ["Mga hakbang sa pagtugon ng MDRRMO", "Mga aksyon han MDRRMO ha pagbaton"],
    "Review and manage flood alerts": ["Suriin at pamahalaan ang mga babala sa baha", "Usisaha ngan dumaraa an mga pahibaro ha baha"],
    "Review threshold warnings and station events, then verify the latest station conditions before acknowledging.": ["Suriin ang mga babalang threshold at kaganapan ng istasyon, pagkatapos ay tiyakin ang pinakabagong kondisyon nito bago kumpirmahin.", "Usisaha an mga pahibaro han threshold ngan mga hitabo ha estasyon, katapos kumpirmaha an pinakabag-o nga kahimtang antes pagkumpirma."],
    "Alert Level 3 history": ["Kasaysayan ng Alert Level 3", "Kasaysayan han Alert Level 3"],
    "Live context": ["Kasalukuyang konteksto", "Yana nga konteksto"],
    "The lists show up to the 100 latest events. \"Active\" means awaiting acknowledgement, not necessarily a current flood condition. Acknowledge-all applies to every active alert.": ["Ipinapakita ng mga listahan ang hanggang 100 pinakabagong kaganapan. Ang \"Aktibo\" ay nangangahulugang naghihintay ng pagkumpirma, hindi kinakailangang kasalukuyang kondisyon ng baha. Saklaw ng pagkumpirma sa lahat ang bawat aktibong babala.", "Iginpapakita han mga lista an tubtob 100 nga pinakabag-o nga hitabo. An \"Aktibo\" nangangahulogan nga naghuhulat hin pagkumpirma, diri kinahanglan nga yana nga kahimtang han baha. Nalakip ha pagkumpirma han ngatanan an tagsa nga aktibo nga pahibaro."],
    "Needs review": ["Kailangang suriin", "Kinahanglan usisahon"],
    "Acknowledge all active": ["Kumpirmahin ang lahat ng aktibo", "Kumpirmaha an ngatanan nga aktibo"],
    "No active alerts awaiting acknowledgement": ["Walang aktibong babalang naghihintay ng pagkumpirma", "Waray aktibo nga pahibaro nga naghuhulat hin pagkumpirma"],
    "This does not indicate that conditions are safe; check the current station reading and official announcements.": ["Hindi ito nangangahulugang ligtas ang kondisyon; tingnan ang kasalukuyang reading ng istasyon at mga opisyal na anunsyo.", "Diri ini nangangahulogan nga talwas na an kahimtang; usisaha an yana nga reading han estasyon ngan opisyal nga mga pahibaro."],
    "Recorded events": ["Mga naitalang kaganapan", "Mga nairekord nga hitabo"],
    "No alert history yet": ["Wala pang kasaysayan ng babala", "Waray pa kasaysayan han pahibaro"],
    "Alerts will appear here when water crosses a warning threshold or the sensor goes offline.": ["Lalabas dito ang mga babala kapag lumampas ang tubig sa threshold o mag-offline ang sensor.", "Makikita dinhi an mga pahibaro kon malapas han tubig an threshold o mag-offline an sensor."],
    "Pending acknowledgement": ["Naghihintay ng pagkumpirma", "Naghuhulat hin pagkumpirma"],
    "Announcements are saved locally, and published posts stay visible until deleted. New posts publish immediately by default; uncheck below to save a draft.": ["Nai-save nang lokal ang mga anunsyo at mananatiling nakikita ang nailathalang post hanggang burahin. Agad na nailalathala bilang default ang bagong post; alisin ang tsek sa ibaba upang i-save bilang draft.", "Gintitipigan ha lokal an mga pahibaro, ngan makikita an mga iginpublikar tubtob nga papason. Awtomatiko nga iginpapublikar dayon an bag-o nga post; kuhaa an tsek ha ubos basi tipigan sugad nga draft."],
    "Use a short, specific heading residents can understand at a glance.": ["Gumamit ng maikli at tiyak na pamagat na madaling maintindihan ng mga residente.", "Gumamit hin halipot ngan espisipiko nga ulohan nga masayon masabtan han mga residente."],
    "Include the affected area, safety guidance, and any useful timing information.": ["Isama ang apektadong lugar, gabay sa kaligtasan, at mahalagang impormasyon tungkol sa oras.", "Iupod an apektado nga lugar, giya ha kahilwasan, ngan importante nga impormasyon mahitungod han oras."],
    "Add up to 5 photos. JPG, PNG, or WebP; max 5 MB per image.": ["Magdagdag ng hanggang 5 larawan. JPG, PNG, o WebP; hanggang 5 MB bawat larawan.", "Pagdugang hin tubtob 5 nga retrato. JPG, PNG, o WebP; tubtob 5 MB an tagsa nga retrato."],
    "Advisory level": ["Antas ng advisory", "Alert Level han pahibaro"],
    "Use the MDRRMO protocol for the selected official warning level.": ["Sundin ang protocol ng MDRRMO para sa napiling opisyal na antas ng babala.", "Sunda an protocol han MDRRMO para ha pinili nga opisyal nga Alert Level."],
    "All residents": ["Lahat ng residente", "Ngatanan nga residente"],
    "Municipality-wide reaches all residents.": ["Umaabot sa lahat ng residente ang saklaw ng buong munisipalidad.", "Naabot ha ngatanan nga residente an bug-os nga munisipyo."],
    "Publish immediately": ["I-publish agad", "I-publish dayon"],
    "New posts are checked by default. Uncheck to save as a draft.": ["Naka-check bilang default ang mga bagong post. Alisin ang tsek upang i-save bilang draft.", "May tsek na ha bag-o nga mga post sugad nga default. Kuhaa an tsek basi tipigan sugad nga draft."],
    "Cancel editing": ["Kanselahin ang pag-edit", "Kanselahon an pag-edit"],
    "Announcement library": ["Library ng mga anunsyo", "Library han mga pahibaro"],
    "Published & drafts": ["Mga nailathala at draft", "Mga iginpublikar ngan draft"],
    "No announcements yet": ["Wala pang mga anunsyo", "Waray pa mga pahibaro"],
    "Create an announcement to share official updates with residents.": ["Gumawa ng anunsyo upang ibahagi sa mga residente ang mga opisyal na update.", "Paghimo hin pahibaro basi ipaangbit ha mga residente an opisyal nga mga update."],
    "Notify subscribed devices": ["Abisuhan ang mga naka-subscribe na device", "Pahibaroon an mga naka-subscribe nga device"],
    "No announcements match your search. Try another title or message.": ["Walang tumutugmang anunsyo sa paghahanap mo. Subukan ang ibang pamagat o mensahe.", "Waray pahibaro nga nagtutugma ha imo pamiling. Sulayi an iba nga ulohan o mensahe."],
    "Community reports are not emergency calls.": ["Hindi kapalit ng tawag sa emerhensiya ang mga ulat ng komunidad.", "Diri kasaliwan han tawag ha emerhensya an mga report han komunidad."],
    "Review submissions and share a concise follow-up residents can safely act on. For immediate danger, direct residents to the appropriate emergency service. Do not promise a response time unless confirmed.": ["Suriin ang mga isinumite at magbigay ng maikling follow-up na ligtas na masusunod ng mga residente. Sa agarang panganib, ituro sila sa naaangkop na serbisyong pang-emerhensiya. Huwag mangako ng oras ng pagtugon kung hindi ito kumpirmado.", "Usisaha an mga iginpasa ngan maghatag hin halipot nga follow-up nga talwas nga masusunod han mga residente. Kon may dayon nga peligro, igtutdo hira ha angay nga serbisyo ha emerhensya. Ayaw pagsaad hin oras han pagbaton kon diri pa kumpirmado."],
    "Reports in this view": ["Mga ulat sa view na ito", "Mga report hini nga view"],
    "Issue activity": ["Aktibidad ng mga isyu", "Aktibidad han mga isyu"],
    "Community report trends": ["Mga trend ng ulat ng komunidad", "Mga trend han mga report han komunidad"],
    "Most reported issue": ["Pinakamaraming iniulat na isyu", "Pinakadamu nga ginsumat nga isyu"],
    "The chart follows the selected status and barangay filters.": ["Sinusunod ng chart ang mga napiling filter ng status at barangay.", "Ginsusunod han chart an pinili nga mga filter han kahimtang ngan barangay."],
    "Filter the queue by review status or barangay.": ["Salain ang pila ayon sa status ng pagsusuri o barangay.", "Salaan an pila sumala han kahimtang han pag-usisa o barangay."],
    "All statuses": ["Lahat ng status", "Ngatanan nga kahimtang"],
    "Apply filters": ["Ilapat ang mga filter", "I-aplikar an mga filter"],
    "Resident submissions": ["Mga isinumite ng residente", "Mga iginpasa han residente"],
    "Open a report to review the full submission and follow-up options.": ["Magbukas ng ulat upang suriin ang buong isinumite at mga opsyon sa follow-up.", "Abrihi an report basi usisahon an bug-os nga iginpasa ngan mga opsyon ha follow-up."],
    "Download CSV": ["I-download ang CSV", "I-download an CSV"],
    "No reports found": ["Walang nahanap na mga ulat", "Waray nakit-an nga mga report"],
    "No community reports match the selected filters. Try a different status or barangay.": ["Walang ulat ng komunidad na tumutugma sa mga napiling filter. Subukan ang ibang status o barangay.", "Waray report han komunidad nga nagtutugma ha pinili nga mga filter. Sulayi an iba nga kahimtang o barangay."],
    "Community report": ["Ulat ng komunidad", "Report han komunidad"],
    "View attached photo": ["Tingnan ang kalakip na larawan", "Kitaa an iginkabit nga retrato"],
    "(opens in new tab)": ["(bubukas sa bagong tab)", "(maabri ha bag-o nga tab)"],
    "Monitoring data": ["Datos ng pagsubaybay", "Datos han pagbantay"],
    "Latest readings": ["Pinakabagong mga reading", "Pinakabag-o nga mga reading"],
    "View history": ["Tingnan ang kasaysayan", "Kitaa an kasaysayan"],
    "Access activity": ["Aktibidad ng pag-access", "Aktibidad han pag-access"],
    "Recent sign-ins": ["Mga kamakailang pag-sign in", "Bag-o la nga mga pag-sign in"],
    "Manage residents": ["Pamahalaan ang mga residente", "Pagdumaraa an mga residente"],
    "Trends & community response": ["Mga trend at pagtugon ng komunidad", "Mga trend ngan pagbaton han komunidad"],
    "Compare stored river readings, local rainfall, alerts, station activity, and community reports.": ["Ihambing ang mga nakaimbak na reading ng ilog, lokal na ulan, mga babala, aktibidad ng istasyon, at mga ulat ng komunidad.", "Ikompara an gintipigan nga mga reading han salog, lokal nga uran, mga pahibaro, aktibidad han estasyon, ngan mga report han komunidad."],
    "Reporting period": ["Panahon ng pag-uulat", "Panahon han pagreport"],
    "Last 30 days": ["Nakaraang 30 araw", "Naglabay nga 30 ka adlaw"],
    "Water readings": ["Mga reading ng tubig", "Mga reading han tubig"],
    "stored records in this period": ["nakaimbak na tala sa panahong ito", "gintipigan nga mga rekord hini nga panahon"],
    "Highest water level": ["Pinakamataas na antas ng tubig", "Pinakahitaas nga kahitaas han tubig"],
    "maximum recorded level": ["pinakamataas na naitalang antas", "pinakahitaas nga nairekord nga kahitaas"],
    "Average water level": ["Karaniwang antas ng tubig", "Kasagaran nga kahitaas han tubig"],
    "mean of stored readings": ["average ng mga nakaimbak na reading", "average han gintipigan nga mga reading"],
    "Alert Level 3 readings": ["Mga reading sa Alert Level 3", "Mga reading ha Alert Level 3"],
    "Sensor database": ["Database ng sensor", "Database han sensor"],
    "Water level history & thresholds": ["Kasaysayan ng antas ng tubig at mga threshold", "Kasaysayan han kahitaas han tubig ngan mga threshold"],
    "Water level · cm": ["Antas ng tubig · cm", "Kahitaas han tubig · cm"],
    "Rainfall monitoring": ["Pagsubaybay sa ulan", "Pagbantay han uran"],
    "Enter verified center details, then mark its location on the map so residents can find it.": ["Ilagay ang beripikadong detalye ng sentro, pagkatapos ay markahan ang lokasyon nito sa mapa upang mahanap ito ng mga residente.", "Ibutang an napamatud-an nga mga detalye han sentro, katapos markahi an lokasyon hini ha mapa basi makit-an han mga residente."],
    "Street address or landmark": ["Address ng kalye o palatandaan", "Address han kalsada o timailhan"],
    "A pin is required. Click the map to set the location, or enter latitude (9–12) and longitude (123–127).": ["Kailangan ng pin. I-click ang mapa upang itakda ang lokasyon, o ilagay ang latitude (9–12) at longitude (123–127).", "Kinahanglan hin pin. I-click an mapa basi itakda an lokasyon, o ibutang an latitude (9–12) ngan longitude (123–127)."],
    "Capacity note": ["Paalala tungkol sa kapasidad", "Nota mahitungod han kapasidad"],
    "Public contact number": ["Pampublikong contact number", "Pampubliko nga contact number"],
    "Center photo (optional)": ["Larawan ng sentro (opsyonal)", "Retrato han sentro (opsyonal)"],
    "No center photo uploaded": ["Walang na-upload na larawan ng sentro", "Waray na-upload nga retrato han sentro"],
    "Visible in resident directory": ["Makikita sa direktoryo ng residente", "Makikita ha direktoryo han residente"],
    "Turn this off to keep the center saved but hide it from residents.": ["I-off ito upang manatiling naka-save ang sentro ngunit maitago sa mga residente.", "I-off ini basi matipigan an sentro pero tagoon tikang ha mga residente."],
    "Managed evacuation centers": ["Mga pinamamahalaang sentro ng paglikas", "Mga ginmamandoan nga sentro han pagbakwit"],
    "Manage the locations residents can use for directions and emergency planning.": ["Pamahalaan ang mga lokasyong magagamit ng mga residente para sa direksyon at pagpaplano sa emerhensiya.", "Pagdumaraa an mga lokasyon nga magagamit han mga residente para ha direksyon ngan pagplano ha emerhensya."],
    "No centers added yet": ["Wala pang naidaragdag na mga sentro", "Waray pa nadudugang nga mga sentro"],
    "Add an evacuation center to make its verified location available in the resident directory.": ["Magdagdag ng sentro ng paglikas upang mailagay sa direktoryo ng residente ang beripikadong lokasyon nito.", "Pagdugang hin sentro han pagbakwit basi maipakita ha direktoryo han residente an napamatud-an nga lokasyon hini."],
    "Search evacuation centers": ["Maghanap ng mga sentro ng paglikas", "Pamiling hin mga sentro han pagbakwit"],
    "View center details": ["Tingnan ang mga detalye ng sentro", "Kitaa an mga detalye han sentro"],
    "Only plans residents choose to share appear here": ["Dito lamang makikita ang mga planong piniling ibahagi ng mga residente", "Dinhi la makikita an mga plano nga ginpili han mga residente nga ipaangbit"],
    "Residents can revoke sharing at any time, and revoked plans are removed from this list. Use these plans alongside official barangay assignments, not as a substitute for them.": ["Maaaring bawiin ng mga residente ang pahintulot sa pagbabahagi anumang oras; aalisin sa listahang ito ang mga planong binawi. Gamitin ang mga planong ito kasabay ng opisyal na pagtatalaga ng barangay, hindi bilang kapalit nito.", "Mahimo bawion han mga residente an pagpaangbit bisan san-o, ngan kukuhaon ha lista an mga plano nga ginbawi. Gamita ini kaupod han opisyal nga mga toka han barangay, diri sugad nga kasaliwan hini."],
    "Plans unavailable": ["Hindi available ang mga plano", "Diri available an mga plano"],
    "Resident coordination": ["Koordinasyon ng residente", "Koordinasyon han residente"],
    "Find plans by resident name, barangay, or destination.": ["Maghanap ng mga plano ayon sa pangalan ng residente, barangay, o destinasyon.", "Pamiling hin mga plano sumala han ngaran han residente, barangay, o destinasyon."],
    "Search shared plans": ["Maghanap ng mga ibinahaging plano", "Pamiling hin mga ginpaangbit nga plano"],
    "Out-of-area contact": ["Contact na nasa labas ng lugar", "Contact nga aadto ha gawas han lugar"],
    "People expected to evacuate": ["Mga taong inaasahang lilikas", "Mga tawo nga ginlalaoman nga mabakwit"],
    "Last reviewed": ["Huling sinuri", "Kataposan nga gin-usisa"],
    "Consent recorded": ["Naitala ang pahintulot", "Nairekord an pagtugot"],
    "Location details": ["Mga detalye ng lokasyon", "Mga detalye han lokasyon"],
    "Location name": ["Pangalan ng lokasyon", "Ngaran han lokasyon"],
    "Photo for the map pin": ["Larawan para sa pin ng mapa", "Retrato para ha pin han mapa"],
    "Add a clear photo so residents can recognize this location when they open the pin. JPG, PNG, or WebP, up to 3 MB. Uploading a new photo replaces the current one.": ["Magdagdag ng malinaw na larawan upang makilala ng mga residente ang lokasyong ito kapag binuksan nila ang pin. JPG, PNG, o WebP, hanggang 3 MB. Papalitan ng bagong upload ang kasalukuyang larawan.", "Pagdugang hin matin-aw nga retrato basi makilala han mga residente ini nga lokasyon kon abrihan nira an pin. JPG, PNG, o WebP, tubtob 3 MB. Ililisan han bag-o nga retrato an yana nga retrato."],
    "Current map pin photo": ["Kasalukuyang larawan ng pin sa mapa", "Yana nga retrato han pin ha mapa"],
    "No photo selected. It will appear when residents open this pin.": ["Walang napiling larawan. Lalabas ito kapag binuksan ng mga residente ang pin na ito.", "Waray pinili nga retrato. Makikita ini kon abrihan han mga residente ini nga pin."],
    "Pin location": ["Lokasyon ng pin", "Lokasyon han pin"],
    "Click the map to place the pin. You can also enter coordinates directly.": ["I-click ang mapa upang ilagay ang pin. Maaari mo ring direktang ilagay ang mga coordinate.", "I-click an mapa basi ibutang an pin. Mahimo mo liwat direktang ibutang an mga coordinate."],
    "Show on resident maps": ["Ipakita sa mga mapa ng residente", "Ipakita ha mga mapa han residente"],
    "Resident map directory": ["Direktoryo ng mapa para sa residente", "Direktoryo han mapa para ha residente"],
    "Managed hazard pins": ["Mga pin ng panganib na pinamamahalaan", "Mga ginmamandoan nga pin han peligro"],
    "matching hazard pins": ["mga tumutugmang pin ng panganib", "mga pin han peligro nga nagtutugma"],
    "Search hazard pins": ["Maghanap ng mga pin ng panganib", "Pamiling hin mga pin han peligro"],
    "No hazard pins have been added yet. Use the form above to add a verified location.": ["Wala pang naidaragdag na pin ng panganib. Gamitin ang form sa itaas upang magdagdag ng beripikadong lokasyon.", "Waray pa nadudugang nga pin han peligro. Gamita an porma ha igbaw basi magdugang hin napamatud-an nga lokasyon."],
    "Find station readings": ["Maghanap ng mga reading ng istasyon", "Pamiling hin mga reading han estasyon"],
    "Filter history": ["Salain ang kasaysayan", "Salaan an kasaysayan"],
    "Choose a date range and warning level, or start with a quick filter.": ["Pumili ng saklaw ng petsa at antas ng babala, o magsimula sa mabilis na filter.", "Pagpili hin sakop han petsa ngan Alert Level, o tikangi ha madagmit nga filter."],
    "Quick ranges": ["Mabilis na mga saklaw", "Madagmit nga mga sakop"],
    "Alert Level 3 only": ["Alert Level 3 lamang", "Alert Level 3 la"],
    "CSV - raw readings": ["CSV - mga hilaw na reading", "CSV - hilaw nga mga reading"],
    "Download sensor records for spreadsheets": ["I-download ang mga tala ng sensor para sa spreadsheet", "I-download an mga rekord han sensor para ha spreadsheet"],
    "Branded summary, chart, and readings table": ["Buod na may tatak, chart, at talahanayan ng mga reading", "Buod nga may tatak, chart, ngan lamesa han mga reading"],
    "Warning-level trends": ["Mga trend ng antas ng babala", "Mga trend han Alert Level"],
    "Water level over time": ["Antas ng tubig sa paglipas ng oras", "Kahitaas han tubig ha paglabay han panahon"],
    "Compare average station readings by warning category.": ["Ihambing ang karaniwang mga reading ng istasyon ayon sa kategorya ng babala.", "Ikompara an kasagaran nga mga reading han estasyon sumala han kategorya han pahibaro."],
    "No readings are available for this period.": ["Walang available na mga reading sa panahong ito.", "Waray available nga mga reading hini nga panahon."],
    "Station records": ["Mga tala ng istasyon", "Mga rekord han estasyon"],
    "Reading history": ["Kasaysayan ng mga reading", "Kasaysayan han mga reading"],
    "No readings found": ["Walang nahanap na mga reading", "Waray nakit-an nga mga reading"],
    "Automatic status check every 2 seconds": ["Awtomatikong pagsusuri ng status kada 2 segundo", "Awtomatiko nga pag-usisa han kahimtang kada 2 segundo"],
    "Official warning level": ["Opisyal na antas ng babala", "Opisyal nga Alert Level"],
    "Thresholds from current monitoring configuration": ["Mga threshold mula sa kasalukuyang configuration ng pagsubaybay", "Mga threshold tikang ha yana nga configuration han pagbantay"],
    "Based on recent sensor readings": ["Batay sa mga kamakailang reading ng sensor", "Sumala ha bag-o nga mga reading han sensor"],
    "Water level trend": ["Trend ng antas ng tubig", "Trend han kahitaas han tubig"],
    "Distance to next alert level": ["Layo sa susunod na antas ng babala", "Kahilayo ha sunod nga Alert Level"],
    "Last reading:": ["Huling reading:", "Kataposan nga reading:"],
    "Flood condition": ["Kondisyon ng baha", "Kahimtang han baha"],
    "Water level against configured thresholds": ["Antas ng tubig kumpara sa mga nakatakdang threshold", "Kahitaas han tubig kon ikompara ha gintakda nga mga threshold"],
    "Download report data": ["I-download ang datos ng ulat", "I-download an datos han report"],
    "Download this operations snapshot as a spreadsheet.": ["I-download bilang spreadsheet ang buod na ito ng mga operasyon.", "I-download sugad nga spreadsheet ini nga snapshot han mga operasyon."],
    "CSV spreadsheet": ["CSV spreadsheet", "CSV spreadsheet"],
    "Use the CSV file to review and analyze this report data.": ["Gamitin ang CSV file upang suriin at pag-aralan ang datos ng ulat na ito.", "Gamita an CSV file basi usisahon ngan analisahon ini nga datos han report."],
    "Formal PDF report": ["Pormal na ulat na PDF", "Opisyal nga report nga PDF"],
    "Print-ready MDRRMO letterhead, reporting details, summaries, and readings.": ["Handa nang i-print na may letterhead ng MDRRMO, mga detalye ng ulat, buod, at mga reading.", "Andam na i-print nga may letterhead han MDRRMO, mga detalye han report, mga sumaryo, ngan mga reading."],
    "Complete alert history": ["Kumpletong kasaysayan ng mga babala", "Bug-os nga kasaysayan han mga pahibaro"],
    "Machine-readable CSV of all stored flood alert events and acknowledgements.": ["CSV na mababasa ng makina ng lahat ng nakaimbak na kaganapan at pagkumpirma ng babala sa baha.", "CSV nga mababasa han makina han ngatanan nga gintipigan nga hitabo ngan pagkumpirma han mga pahibaro ha baha."],
    "Operations snapshot": ["Buod ng mga operasyon", "Snapshot han mga operasyon"],
    "Warning status uses the system's configured thresholds.": ["Ginagamit ng status ng babala ang mga threshold na itinakda sa system.", "Gagamiton han kahimtang han pahibaro an mga threshold nga gintakda ha sistema."],
    "Latest station reading": ["Pinakabagong reading ng istasyon", "Pinakabag-o nga reading han estasyon"],
    "Threshold classification": ["Pag-uuri ayon sa threshold", "Pagklasipikar sumala han threshold"],
    "Find resident accounts": ["Maghanap ng mga account ng residente", "Pamiling hin mga account han residente"],
    "Filter the directory by name, barangay, or account activity.": ["Salain ang direktoryo ayon sa pangalan, barangay, o aktibidad ng account.", "Salaan an direktoryo sumala han ngaran, barangay, o aktibidad han account."],
    "Not specified": ["Hindi tinukoy", "Waray iginsumat"],
    "Account activity": ["Aktibidad ng account", "Aktibidad han account"],
    "Signed in at least once": ["Kahit isang beses nang nag-sign in", "Naka-sign in na bisan makausa"],
    "Missing mobile number": ["Walang mobile number", "Waray mobile number"],
    "Export records": ["I-export ang mga tala", "I-export an mga rekord"],
    "Resident records for spreadsheets and data processing": ["Mga tala ng residente para sa spreadsheet at pagproseso ng datos", "Mga rekord han residente para ha spreadsheet ngan pagproseso han datos"],
    "Branded directory with current filters and page numbers": ["Direktoryong may tatak, kasalukuyang mga filter, at numero ng pahina", "Direktoryo nga may tatak, yana nga mga filter, ngan numero han pahina"],
    "Community distribution": ["Pamamahagi sa komunidad", "Pagpanagtag ha komunidad"],
    "Residents by barangay": ["Mga residente ayon sa barangay", "Mga residente sumala han barangay"],
    "Counts use each resident's latest saved barangay.": ["Ginagamit sa bilang ang pinakahuling na-save na barangay ng bawat residente.", "Gagamiton ha ihap an pinakabag-o nga gintipigan nga barangay han tagsa nga residente."],
    "Default order": ["Default na pagkakasunod-sunod", "Default nga pagkasunod-sunod"],
    "Monitoring station": ["Istasyon ng pagsubaybay", "Estasyon han pagbantay"],
    "Riverbank beside Daguitan Bridge, Dulag, Leyte": ["Pampang sa tabi ng Daguitan Bridge, Dulag, Leyte", "Baybay ha ligid han Daguitan Bridge, Dulag, Leyte"],
    "Auto-refresh · every 2 sec": ["Awtomatikong pag-refresh · kada 2 segundo", "Awtomatiko nga pag-refresh · kada 2 segundo"],
    "Last successful reading": ["Huling matagumpay na reading", "Kataposan nga malampuson nga reading"],
    "Need attention": ["Kailangang aksyunan", "Kinahanglan atubangon"],
    "Data pipeline": ["Daloy ng datos", "Daloy han datos"],
    "Connection summary": ["Buod ng koneksiyon", "Sumaryo han koneksyon"],
    "Telemetry freshness and cloud upload queue for this station.": ["Pagiging bago ng telemetry at pila ng mga ia-upload sa cloud para sa istasyong ito.", "Kabag-o han telemetry ngan pila han mga ia-upload ha cloud para hini nga estasyon."],
    "Telemetry source": ["Pinagmulan ng telemetry", "Ginkuhaan han telemetry"],
    "Cloud sync queue": ["Pila ng pag-sync sa cloud", "Pila han pag-sync ha cloud"],
    "Pending upload": ["Naghihintay i-upload", "Naghuhulat i-upload"],
    "Cloud synchronization": ["Pag-synchronize sa cloud", "Pag-sync ha cloud"],
    "Upload queued monitoring records when the connection is available.": ["I-upload sa cloud ang mga nakapilang tala ng pagsubaybay kapag may koneksiyon.", "I-upload ha cloud an nakapilang mga rekord han pagbantay kon may koneksyon."],
    "Force cloud sync now": ["Pilitin ang pag-sync sa cloud ngayon", "Piriton an pag-sync ha cloud yana"],
    "Open live monitoring": ["Buksan ang live na pagsubaybay", "Abrihi an live nga pagbantay"],
    "Offline window settings": ["Mga setting ng offline na panahon", "Mga setting han offline nga panahon"],
    "Flood warning thresholds": ["Mga threshold ng babala sa baha", "Mga threshold han pahibaro ha baha"],
    "Configured levels are based on validated water level in centimeters. These prototype starting thresholds require confirmation against the riverbank markings before operational use.": ["Batay sa napatunayang antas ng tubig sa sentimetro ang mga naka-configure na antas ng babala. Kailangang kumpirmahin ang mga panimulang threshold ng prototype na ito gamit ang mga marka sa pampang bago gamitin sa operasyon.", "Sumala ha napamatud-an nga kahitaas han tubig ha sentimetro an mga naka-configure nga Alert Level. Kinahanglan kumpirmahon ini nga mga tinikangan nga threshold han prototype pinaagi han mga marka ha pangpang antes gamiton ha operasyon."],
    "ALERT LEVEL 1 starting threshold": ["Panimulang threshold ng ALERT LEVEL 1", "Tinikangan nga threshold han ALERT LEVEL 1"],
    "Readings above this value enter official Alert Level 1.": ["Pumapasok sa opisyal na Alert Level 1 ang mga reading na lampas sa halagang ito.", "Masulod ha opisyal nga Alert Level 1 an mga reading nga labaw hini nga kantidad."],
    "Alert Level 2 starting threshold": ["Panimulang threshold ng Alert Level 2", "Tinikangan nga threshold han Alert Level 2"],
    "Readings above this value enter official Alert Level 2.": ["Pumapasok sa opisyal na Alert Level 2 ang mga reading na lampas sa halagang ito.", "Masulod ha opisyal nga Alert Level 2 an mga reading nga labaw hini nga kantidad."],
    "Alert Level 3 starting threshold": ["Panimulang threshold ng Alert Level 3", "Tinikangan nga threshold han Alert Level 3"],
    "Readings above this value enter official Alert Level 3.": ["Pumapasok sa opisyal na Alert Level 3 ang mga reading na lampas sa halagang ito.", "Masulod ha opisyal nga Alert Level 3 an mga reading nga labaw hini nga kantidad."],
    "Monitoring configuration": ["Configuration ng pagsubaybay", "Configuration han pagbantay"],
    "The station is on the riverbank beside Daguitan Bridge. Validate its vertical reference against the existing color markings before relying on thresholds.": ["Nasa pampang ng ilog ang istasyon sa tabi ng Daguitan Bridge. Tiyakin ang vertical reference nito gamit ang mga kasalukuyang marka ng kulay bago umasa sa mga threshold.", "Aada ha pangpang han salog an estasyon ha sapit han Daguitan Bridge. Kumpirmaha an vertical reference hini pinaagi han aada nga mga marka han kolor antes sumarig ha mga threshold."],
    "Vertical reference height": ["Taas ng vertical reference", "Kahitaas han vertical reference"],
    "Calibrated vertical distance from the sensor face to the measurement datum, in cm.": ["Naka-calibrate na patayong distansiya mula sa harap ng sensor hanggang sa measurement datum, sa cm.", "Naka-calibrate nga patindog nga distansya tikang ha atubangan han sensor tubtob ha measurement datum, ha cm."],
    "Mark sensor offline after": ["Itakda ang sensor bilang offline makalipas ang", "Markahi nga offline an sensor katapos han"],
    "Offline status is shown after this period without a reading.": ["Ipinapakita ang offline status kapag lumipas ang panahong ito nang walang reading.", "Iginpapakita an offline nga kahimtang katapos hini nga panahon nga waray reading."],
    "Device ingest endpoint": ["Endpoint ng pagtanggap ng datos ng device", "Endpoint han pagkarawat hin datos tikang ha device"],
    "Send SMS to residents": ["Magpadala ng SMS sa mga residente", "Magpadara hin SMS ha mga residente"],
    "Compose an emergency message and review it before sending to residents with a mobile number on file.": ["Bumuo ng mensahe para sa emerhensiya at suriin ito bago ipadala sa mga residenteng may nakatalang mobile number.", "Paghimo hin mensahe para ha emerhensya ngan usisaha ini antes ipadara ha mga residente nga may nakatala nga mobile number."],
    "Test iProg API connection": ["Subukan ang koneksiyon sa iProg API", "Sulayi an koneksyon ha iProg API"],
    "Checks the API token and current SMS credit balance. This test does not send a text message.": ["Sinusuri nito ang API token at kasalukuyang balanse ng SMS credit. Hindi ito nagpapadala ng text message.", "Ginsususi hini an API token ngan yana nga balanse han SMS credit. Diri ini nagpapadara hin text message."],
    "Custom sender name:": ["Pasadyang pangalan ng nagpadala:", "Pinili nga ngaran han nagpadara:"],
    "Automatic alert SMS": ["Awtomatikong SMS ng babala", "Awtomatiko nga SMS han pahibaro"],
    "When enabled, a new sensor reading that changes the bridge status to Yellow or Red sends an alert to residents with mobile numbers. Enabling it does not send a message immediately. Manual broadcasts remain available either way.": ["Kapag pinagana, magpapadala ng babala sa mga residenteng may mobile number ang bagong reading ng sensor na magpapalit sa status ng tulay sa Yellow o Red. Hindi agad nagpapadala ng mensahe ang pagpapagana nito. Magagamit pa rin ang mga manu-manong broadcast.", "Kon i-enable, magpapadara hin pahibaro ha mga residente nga may mobile number an bag-o nga reading han sensor nga magliliwan han kahimtang han tulay ngadto ha Yellow o Red. Diri dayon nagpapadara hin mensahe an pag-enable hini. Magagamit la gihapon an manwal nga mga broadcast."],
    "Automatic sends use the sensor-ingest request, so a slow SMS gateway can delay its response.": ["Ginagamit ng mga awtomatikong pagpapadala ang kahilingan ng sensor-ingest, kaya maaaring maantala ang tugon kapag mabagal ang SMS gateway.", "Gagamiton han awtomatiko nga mga pagpadara an sensor-ingest request, salit mahimo maurhi an baton kon mahinay an SMS gateway."],
    "Confirm to enable automatic alerts. Future Yellow or Red status transitions can text residents; no message is sent immediately.": ["Kumpirmahin upang paganahin ang mga awtomatikong babala. Maaaring mag-text sa mga residente ang susunod na paglipat ng status sa Yellow o Red; walang agarang ipapadalang mensahe.", "Kumpirmaha basi i-enable an awtomatiko nga mga pahibaro. Mahimo mag-text ha mga residente an masunod nga pagbalhin han kahimtang ngadto ha Yellow o Red; waray dayon nga mensahe nga ipadadara."],
    "Confirm and turn on": ["Kumpirmahin at i-on", "Kumpirmaha ngan i-on"],
    "Saving automatic SMS setting…": ["Sine-save ang setting ng awtomatikong SMS…", "Gintitipigan an setting han awtomatiko nga SMS…"],
    "Request accepted by iProg": ["Tinanggap ng iProg ang kahilingan", "Ginkarawat han iProg an hangyo"],
    "Queue acceptance does not confirm delivery to the recipient's handset.": ["Hindi pinatutunayan ng pagtanggap sa pila na naihatid ang mensahe sa telepono ng tatanggap.", "Diri nagpapamatuod an pagkarawat ha pila nga naihatid an mensahe ha telepono han nakarawat."],
    "Last automatic alert": ["Huling awtomatikong babala", "Kataposan nga awtomatiko nga pahibaro"],
    "iProg request results": ["Mga resulta ng kahilingan sa iProg", "Mga resulta han hangyo ha iProg"],
    "Daguitan Monitor": ["Monitor ng Daguitan", "Monitor han Daguitan"],
    "MDRRMO Admin Portal": ["Portal ng Admin ng MDRRMO", "Portal han Admin han MDRRMO"],
    "Review and respond": ["Suriin at tumugon", "Usisaha ngan baton"],
    "Report status": ["Status ng ulat", "Kahimtang han report"],
    "Choose the stage that best describes the report right now.": ["Piliin ang yugtong pinakamahusay na naglalarawan sa kasalukuyang ulat.", "Pagpili han yugto nga pinakamaopay nga naghuhulagway han yana nga report."],
    "Message to the resident": ["Mensahe para sa residente", "Mensahe para ha residente"],
    "Share confirmed information or practical guidance only. This message is visible to the resident.": ["Magbahagi lamang ng kumpirmadong impormasyon o praktikal na gabay. Makikita ng residente ang mensaheng ito.", "Ipaangbit la an napamatud-an nga impormasyon o praktikal nga giya. Makikita han residente ini nga mensahe."],
    "Save status and message": ["I-save ang status at mensahe", "Tipigi an kahimtang ngan mensahe"],
    "Last saved by ·": ["Huling na-save ni ·", "Kataposan nga gintipigan ni ·"],
    "Bucket averages from recorded sensor readings; horizontal guides use the configuWARNING thresholds.": ["Mga average sa bawat pagitan mula sa mga naitalang reading ng sensor; ginagamit ng mga pahalang na gabay ang mga itinakdang threshold ng babala.", "Mga average ha tagsa nga interval tikang ha nairekord nga mga reading han sensor; ginagamit han mga pinahigda nga giya an gintakda nga mga threshold han pahibaro."],
    "Daily totals from Open-Meteo weather data, separate from river sensor readings.": ["Mga kabuuang pang-araw-araw mula sa datos ng panahon ng Open-Meteo, hiwalay sa mga reading ng sensor ng ilog.", "Adlaw-adlaw nga mga total tikang ha datos han panahon han Open-Meteo, bulag ha mga reading han sensor han salog."],
    "Precipitation · mm": ["Pag-ulan · mm", "Pag-uran · mm"],
    "Today's total is partial through the latest available Open-Meteo hour.": ["Bahagya pa lamang ang kabuuan ngayong araw hanggang sa pinakabagong oras na available sa Open-Meteo.", "Diri pa bug-os an total yana nga adlaw tubtob ha pinakabag-o nga oras nga available ha Open-Meteo."],
    "Source: Open-Meteo · Dulag coordinates": ["Pinagmulan: Open-Meteo · mga coordinate ng Dulag", "Ginkuhaan: Open-Meteo · mga coordinate han Dulag"],
    "Change between intervals": ["Pagbabago sa pagitan ng mga interval", "Pagbag-o ha butnga han mga interval"],
    "Rate derived from consecutive bucket-average readings; gaps remain visible.": ["Kinuwenta ang bilis mula sa magkasunod na average ng mga reading; nananatiling nakikita ang mga puwang.", "Ginkwenta an kadasig tikang ha sunod-sunod nga average han mga reading; nagpapabilin nga nakikita an mga gutak."],
    "Rate · cm/min": ["Bilis · cm/min", "Kadasig · cm/min"],
    "Stored alerts": ["Mga nakaimbak na babala", "Mga gintipigan nga pahibaro"],
    "Alerts by recorded warning severity.": ["Mga babala ayon sa naitalang tindi ng babala.", "Mga pahibaro sumala han nairekord nga kagrabe han pahibaro."],
    "Station and network": ["Istasyon at network", "Estasyon ngan network"],
    "Upload a real photo of this facility (JPG, PNG, or WebP; up to 3 MB). Residents can view it with the center details.": ["Mag-upload ng totoong larawan ng pasilidad na ito (JPG, PNG, o WebP; hanggang 3 MB). Makikita ito ng mga residente kasama ng mga detalye ng sentro.", "Mag-upload hin tinuod nga retrato hini nga pasilidad (JPG, PNG, o WebP; tubtob 3 MB). Makikita ini han mga residente kaupod han mga detalye han sentro."],
    "Showing all centers": ["Ipinapakita ang lahat ng sentro", "Iginpapakita an ngatanan nga mga sentro"],
    "Delete evacuation center?": ["Burahin ang sentro ng paglikas?", "Papason an sentro han pagbakwit?"],
    "will be removed from the directory. This cannot be undone.": ["ay aalisin sa direktoryo. Hindi na ito maibabalik.", "papason tikang ha direktoryo. Diri na ini maibabalik."],
    "Saved pin location": ["Na-save na lokasyon ng pin", "Gintipigan nga lokasyon han pin"],
    "Open in Google Maps": ["Buksan sa Google Maps", "Abrihi ha Google Maps"],
    "Map preview uses the saved coordinates shown below.": ["Ginagamit ng preview ng mapa ang mga na-save na coordinate sa ibaba.", "Gagamiton han preview han mapa an gintipigan nga mga coordinate ha ubos."],
    "Address or landmark": ["Address o palatandaan", "Address o timailhan"],
    "Capacity information": ["Impormasyon tungkol sa kapasidad", "Impormasyon mahitungod han kapasidad"],
    "PRIVACY & CONSENT": ["PRIBASIYA AT PAHINTULOT", "PRIBASIYA NGAN PAGTUGOT"],
    "Shared family plans": ["Mga ibinahaging plano ng pamilya", "Mga ginpaangbit nga plano han pamilya"],
    "Mark a known hazard location. A pin marks one point, not the surveyed boundary of a hazard area.": ["Markahan ang kilalang lokasyon ng panganib. Isang punto lamang ang minamarkahan ng pin, hindi ang sinukat na hangganan ng lugar ng panganib.", "Markahi an kilala nga lokasyon han peligro. Usa la nga punto an gintutudlok han pin, diri an ginsurbey nga utlanan han lugar nga peligroso."],
    "Image of the selected chart period": ["Larawan ng napiling panahon sa chart", "Retrato han pinili nga panahon ha chart"],
    "Each line shows the average water level in centimeters for readings in that warning category. Starting thresholds: Green cm cm cm.": ["Ipinapakita ng bawat linya ang karaniwang antas ng tubig sa sentimetro para sa mga reading sa kategoryang iyon ng babala. Mga panimulang threshold: Green cm cm cm.", "Iginpapakita han tagsa nga linya an kasagaran nga kahitaas han tubig ha sentimetro para ha mga reading hito nga kategorya han pahibaro. Mga tinikangan nga threshold: Green cm cm cm."],
    "No station readings match these filters. Try a wider date range or": ["Walang reading ng istasyon na tumutugma sa mga filter na ito. Subukan ang mas malawak na saklaw ng petsa o", "Waray reading han estasyon nga nagtutugma hini nga mga filter. Sulayi an mas haluag nga sakop han petsa o"],
    "clear all filters": ["i-clear ang lahat ng filter", "i-clear an ngatanan nga filter"],
    "Internet / sync": ["Internet / pag-sync", "Internet / pag-sync"],
    "Review flood alerts": ["Suriin ang mga babala sa baha", "Usisaha an mga pahibaro ha baha"],
    "Publish advisory": ["Maglathala ng advisory", "Ipublikar an pahibaro"],
    "Estimated Time to Next Alert Level:": ["Tinatayang oras bago ang susunod na antas ng babala:", "Ginbanabana nga oras tubtob ha sunod nga Alert Level:"],
    "Sensor status": ["Status ng sensor", "Kahimtang han sensor"],
    "Online": ["May koneksyon", "May koneksyon"],
    "Offline": ["Walang koneksyon", "Waray koneksyon"],
    "Waiting": ["Naghihintay", "Naghuhulat"],
    "Invalid measurement": ["Di-wastong sukat", "Diri balido nga pagsukol"],
    "Unknown": ["Hindi alam", "Diri maaram"],
    "Sensor history · water level in centimeters": ["Kasaysayan ng sensor · antas ng tubig sa sentimetro", "Kasaysayan han sensor · kahitaas han tubig ha sentimetro"],
    "Water level history and threshold analysis": ["Kasaysayan ng antas ng tubig at pagsusuri ng threshold", "Kasaysayan han kahitaas han tubig ngan pag-usisa han threshold"],
    "Stored readings shown against the configuWARNING thresholds. Sensor history is independent of weather data.": ["Ipinapakita ang mga nakaimbak na reading kumpara sa mga itinakdang threshold ng babala. Hiwalay sa datos ng panahon ang kasaysayan ng sensor.", "Iginpapakita an gintipigan nga mga reading kon ikompara ha gintakda nga mga threshold han pahibaro. Bulag ha datos han panahon an kasaysayan han sensor."],
    "REPORT EXPORT": ["I-EXPORT ANG ULAT", "I-EXPORT AN REPORT"],
    "Download PDF": ["I-download ang PDF", "I-download an PDF"],
    "Current water level": ["Kasalukuyang antas ng tubig", "Yana nga kahitaas han tubig"],
    "Warning status": ["Status ng babala", "Kahimtang han pahibaro"],
    "Stored readings": ["Mga nakaimbak na reading", "Mga gintipigan nga reading"],
    "MONITORING DATA": ["DATOS NG PAGSUBAYBAY", "DATOS HAN PAGBANTAY"],
    "Recent readings": ["Mga kamakailang reading", "Bag-o la nga mga reading"],
    "Report extract": ["Bahagi ng ulat", "Bahin han report"],
    "Highest level": ["Pinakamataas na antas", "Pinakahitaas nga Alert Level"],
    "Lowest level": ["Pinakamababang antas", "Pinak’ubos nga Alert Level"],
    "No readings for this period": ["Walang reading sa panahong ito", "Waray reading hini nga panahon"],
    "Counts use each resident’s latest saved barangay.": ["Ginagamit sa bilang ang pinakahuling na-save na barangay ng bawat residente.", "Gagamiton ha ihap an pinakabag-o nga gintipigan nga barangay han tagsa nga residente."],
    "No barangay data yet. Residents can add their barangay when they register or update their profile.": ["Wala pang datos ng barangay. Maidaragdag ng mga residente ang kanilang barangay kapag nagparehistro o nag-update ng profile.", "Waray pa datos han barangay. Mahimo idugang han mga residente an ira barangay kon magparehistro o mag-update han ira profile."],
    "Newest registered": ["Pinakabagong nagparehistro", "Pinakabag-o nga nagparehistro"],
    "Oldest registered": ["Pinakamatagal nang nakarehistro", "Pinakadaan nga nakarehistro"],
    "Least recent sign-in": ["Pinakamatagal mula noong huling pag-sign in", "Pinakadaan tikang han kataposan nga pag-sign in"],
    "Most sign-ins": ["Pinakamaraming pag-sign in", "Pinakadamu nga pag-sign in"],
    "Fewest sign-ins": ["Pinakakaunting pag-sign in", "Pinakagutiay nga pag-sign in"],
    "No residents match these filters.": ["Walang residenteng tumutugma sa mga filter na ito.", "Waray residente nga nagtutugma hini nga mga filter."],
    "No resident accounts are registered yet. Community members can": ["Wala pang nakarehistrong account ng residente. Maaaring", "Waray pa nakarehistro nga mga account han residente. Mahimo"],
    "to see all registered residents.": ["upang makita ang lahat ng nakarehistrong residente.", "basi makita an ngatanan nga nakarehistro nga residente."],
    "View profile": ["Tingnan ang profile", "Kitaa an profile"],
    "DELIVERY PREFERENCES": ["MGA KAGUSTUHAN SA PAGHATID", "MGA KARUYAG HA PAGPADARA"],
    "Resident push notifications": ["Mga push notification para sa residente", "Mga push notification para ha residente"],
    "Browser push requires residents to opt in. In-portal notices remain available.": ["Kailangang mag-opt in ng mga residente para sa browser push. Mananatiling available ang mga abiso sa portal.", "Kinahanglan mag-opt in an mga residente para ha browser push. Magagamit la gihapon an mga pahibaro ha portal."],
    "Resident email notifications": ["Mga email notification para sa residente", "Mga email notification para ha residente"],
    "Unavailable: outbound email is not configured for this installation.": ["Hindi available: hindi naka-configure ang pagpapadala ng email sa instalasyong ito.", "Diri available: waray ma-configure an pagpadara hin email hini nga instalasyon."],
    "Alert admins on critical threshold": ["Abisuhan ang mga admin sa kritikal na threshold", "Pahibaroon an mga admin ha kritikal nga threshold"],
    "Admin alerts are sent when a red-level record is created.": ["Nagpapadala ng mga babala sa admin kapag may nalikhang tala sa pulang antas.", "Nagpapadara hin mga pahibaro ha admin kon may paghimo hin rekord ha pula nga lebel."],
    "Alert admins when sensor offline": ["Abisuhan ang mga admin kapag offline ang sensor", "Pahibaroon an mga admin kon offline an sensor"],
    "iProg queue acceptance does not confirm delivery to residents’ phones.": ["Hindi pinatutunayan ng pagtanggap ng iProg sa pila na naihatid ang mensahe sa mga telepono ng residente.", "Diri nagpapamatuod an pagkarawat han iProg ha pila nga naihatid an mensahe ha mga telepono han residente."],
    "iProg message status": ["Status ng mensahe sa iProg", "Kahimtang han mensahe ha iProg"],
    "Destination:": ["Destinasyon:", "Destinasyon:"],
    "iProg status:": ["Status ng iProg:", "Kahimtang han iProg:"],
    "iProg detail:": ["Detalye ng iProg:", "Detalye han iProg:"],
    "Raw provider status:": ["Hilaw na status mula sa provider:", "Hilaw nga kahimtang tikang ha provider:"],
    "Accepted by iProg": ["Tinanggap ng iProg", "Ginkarawat han iProg"],
    "Check iProg status": ["Suriin ang status ng iProg", "Usisaha an kahimtang han iProg"],
    "iProg did not return a reference, so delivery status cannot be checked.": ["Walang ibinalik na reference ang iProg kaya hindi masusuri ang status ng paghahatid.", "Waray ibinalik nga reference an iProg salit diri masususi an kahimtang han pagpadara."],
    "Resident safety · Dulag, Leyte": ["Kaligtasan ng residente · Dulag, Leyte", "Kahilwasan han residente · Dulag, Leyte"],
    "Search locations": ["Maghanap ng mga lokasyon", "Pamiling hin mga lokasyon"],
    "Filter by center location": ["Salain ayon sa lokasyon ng sentro", "Salaan sumala han lokasyon han sentro"],
    "All center locations": ["Lahat ng lokasyon ng sentro", "Ngatanan nga lokasyon han sentro"],
    "Selecting a barangay filters centers located there; it does not confirm your assigned evacuation center. Follow your barangay officials.": ["Sinasala ng pagpili ng barangay ang mga sentrong naroon; hindi nito kinukumpirma ang itinalagang sentro ng paglikas mo. Sundin ang mga opisyal ng iyong barangay.", "Ginsasalaan han pagpili hin barangay an mga sentro didto; diri hini ginkukumpirma an igintoka nga sentro han imo pagbakwit. Sunda an mga opisyal han iyo barangay."],
    "Show distances from my location": ["Ipakita ang mga distansiya mula sa lokasyon ko", "Ipakita an mga kahirayo tikang ha akon lokasyon"],
    "Location is requested only if you choose the button. Distances are approximate and straight-line, not travel routes.": ["Hihingin lamang ang lokasyon kapag pinili mo ang button. Tinatantiya lamang ang mga distansiya at tuwid na sukat ang mga ito, hindi ruta ng biyahe.", "Hihingyoon la an lokasyon kon pilion mo an button. Banabana la an mga kahirayo ngan tul-id nga sukot ini, diri mga ruta han biyahe."],
    "Scroll down for more centers": ["Mag-scroll pababa para sa iba pang mga sentro", "Mag-scroll paubos para ha dugang nga mga sentro"],
    "Approx. straight-line distance": ["Tinatayang tuwid na distansiya", "Banabana nga tul-id nga kahirayo"],
    "Call contact": ["Tawagan ang contact", "Tawagi an contact"],
    "View details": ["Tingnan ang mga detalye", "Kitaa an mga detalye"],
    "Hygiene supplies": ["Mga gamit sa kalinisan", "Mga gamit ha kalimpyo"],
    "Change of clothes and blanket": ["Pamalit na damit at kumot", "Pampalit nga bado ngan habol"],
    "Communication": ["Komunikasyon", "Komunikasyon"],
    "Stay connected during evacuation.": ["Manatiling may koneksiyon habang lumikas.", "Magpabilin nga may koneksyon samtang nabakwit."],
    "Charged phone": ["Teleponong may karga", "Telepono nga may karga"],
    "Emergency contact list": ["Listahan ng mga contact sa emerhensiya", "Lista han mga contact ha emerhensya"],
    "Small radio if available": ["Maliit na radyo kung mayroon", "Gutiay nga radyo kon may-ada"],
    "Family needs": ["Pangangailangan ng pamilya", "Mga panginahanglan han pamilya"],
    "Supplies for each household member.": ["Mga kagamitan para sa bawat miyembro ng sambahayan.", "Mga suplay para ha tagsa nga membro han panimalay."],
    "Baby or senior-care supplies": ["Mga gamit para sa sanggol o nakatatanda", "Mga gamit para ha minasus-an o pag-ataman han lagas"],
    "Check the current level, trend, and last update on the dashboard. A rising trend means conditions may be changing.": ["Tingnan sa dashboard ang kasalukuyang antas, trend, at huling update. Maaaring nagbabago ang kondisyon kapag tumataas ang trend.", "Usisaha ha dashboard an yana nga lebel, trend, ngan kataposan nga update. Mahimo magbag-o an kahimtang kon nasaka an trend."],
    "View listed evacuation locations and directions. Follow the center assigned by barangay officials if it differs.": ["Tingnan ang mga nakalistang lokasyon ng paglikas at direksyon. Kung iba ang sentrong itinalaga ng mga opisyal ng barangay, iyon ang sundin.", "Kitaa an nakalista nga mga lokasyon han pagbakwit ngan direksyon. Kon iba an sentro nga igintoka han mga opisyal han barangay, ito an sundon."],
    "View evacuation centers": ["Tingnan ang mga sentro ng paglikas", "Kitaa an mga sentro han pagbakwit"],
    "Use the checklist to track essential supplies, documents, medicines, water, and other household needs.": ["Gamitin ang checklist upang subaybayan ang mahahalagang kagamitan, dokumento, gamot, tubig, at iba pang pangangailangan ng sambahayan.", "Gamita an checklist basi masubaybayan an importante nga mga suplay, dokumento, medisina, tubig, ngan iba pa nga panginahanglan han panimalay."],
    "Use announcements for official notices. Do not rely on forwarded or unverified emergency information.": ["Gamitin ang mga anunsyo para sa mga opisyal na pabatid. Huwag umasa sa ipinasa o hindi beripikadong impormasyon tungkol sa emerhensiya.", "Gamita an mga pahibaro para ha opisyal nga mga pahibaro. Ayaw sumarig ha igin-forward o waray mapamatud-i nga impormasyon ha emerhensya."],
    "Follow official instructions immediately": ["Sundin agad ang mga opisyal na tagubilin", "Sunda dayon an opisyal nga mga instruksyon"],
    "Forced evacuation is under the direction of authorized local authorities.": ["Pinangangasiwaan ng mga awtorisadong lokal na awtoridad ang sapilitang paglikas.", "Gindudumara han awtorisado nga lokal nga mga awtoridad an pinirit nga pagbakwit."],
    "Do not walk, drive, or ride through floodwater; follow the evacuation route directed by officials.": ["Huwag maglakad, magmaneho, o sumakay sa tubig-baha; sundin ang rutang itinuro ng mga opisyal.", "Ayaw paglakat, pagmaneho, o pagsakay ha tubig-baha; sundon an ruta han pagbakwit nga igintutdo han mga opisyal."],
    "Official announcements": ["Mga opisyal na anunsyo", "Opisyal nga mga pahibaro"],
    "Go Bag checklist": ["Checklist ng Go Bag", "Checklist han Go Bag"],
    "Print this guide": ["I-print ang gabay na ito", "I-print ini nga giya"],
    "View reported hazards, evacuation centers, and the municipal boundary. Select a map marker for details.": ["Tingnan ang mga iniulat na panganib, sentro ng paglikas, at hangganan ng munisipalidad. Pumili ng marker sa mapa para sa mga detalye.", "Kitaa an mga ginsumat nga peligro, mga sentro han pagbakwit, ngan utlanan han munisipyo. Pagpili hin marka ha mapa para ha mga detalye."],
    "Safety Guide": ["Gabay sa kaligtasan", "Giya ha kahilwasan"],
    "Flood sensor": ["Sensor ng baha", "Sensor han baha"],
    "Local forecast": ["Lokal na pagtataya", "Lokal nga tagna"],
    "Current conditions and a seven-day forecast. Provider updates may arrive less often than this page refreshes.": ["Kasalukuyang kondisyon at pitong-araw na pagtataya. Maaaring mas madalang dumating ang update ng provider kaysa sa pag-refresh ng pahinang ito.", "Yana nga kahimtang ngan tagna para ha pito ka adlaw. Mahimo umabot hin mas talagsa an update han provider kay han pag-refresh hini nga pahina."],
    "Current conditions": ["Kasalukuyang kondisyon", "Yana nga kahimtang"],
    "Weather checked": ["Huling pagsusuri ng panahon", "Kataposan nga pag-usisa han panahon"],
    "Privacy & accuracy": ["Pribasiya at katumpakan", "Pribasiya ngan pagkasakto"],
    "Your location is requested only after you choose it and allow browser access. It is sent to Open-Meteo for a nearby weather estimate and is not saved by this app. Exact conditions require a local weather sensor.": ["Hihingin lamang ang lokasyon mo kapag pinili mo ito at pinayagan ang browser. Ipinapadala ito sa Open-Meteo para sa pagtataya ng lagay ng panahon sa malapit at hindi ito sine-save ng app na ito. Kailangan ng lokal na weather sensor para sa eksaktong kondisyon.", "Hihingyoon la an imo lokasyon katapos mo ini pilion ngan tugotan an browser. Ipapadara ini ha Open-Meteo para ha banabana han panahon ha hirani ngan diri ini gintitipigan hini nga app. Kinahanglan hin lokal nga weather sensor para ha eksakto nga kahimtang."],
    "Weather details": ["Mga detalye ng panahon", "Mga detalye han panahon"],
    "Photo (optional)": ["Larawan (opsyonal)", "Retrato (opsyonal)"],
    "No photo selected.": ["Walang napiling larawan.", "Waray pinili nga retrato."],
    "Submit report": ["Isumite ang ulat", "Ipasa an report"],
    "Your report and optional photo are visible only to you and authorized MDRRMO admins. Reports are stored in this site's local database.": ["Ikaw lamang at ang mga awtorisadong admin ng MDRRMO ang makakakita sa ulat at opsyonal na larawan mo. Nakaimbak ang mga ulat sa lokal na database ng site na ito.", "Ikaw la ngan an awtorisado nga mga admin han MDRRMO an makakakita han imo report ngan opsyonal nga retrato. Gintitipigan an mga report ha lokal nga database hini nga site."],
    "Choose a photo": ["Pumili ng larawan", "Pagpili hin retrato"],
    "Mobile number": ["Mobile number", "Mobile number"],
    "Select your barangay": ["Piliin ang iyong barangay", "Pagpili han iyo barangay"],
    "Keep your barangay current for local emergency coordination.": ["Panatilihing napapanahon ang barangay mo para sa lokal na koordinasyon sa emerhensiya.", "Tipigi nga bag-o an imo barangay para ha lokal nga koordinasyon ha emerhensya."],
    "Save contact details": ["I-save ang mga detalye ng contact", "Tipigi an mga detalye han contact"],
    "Username changes are not available.": ["Hindi maaaring baguhin ang username.", "Diri mahimo bag-uhon an username."],
    "Account type": ["Uri ng account", "Klase han account"],
    "Account security": ["Seguridad ng account", "Seguridad han account"],
    "Change password": ["Palitan ang password", "Ilisi an password"],
    "Enter your current password to confirm it’s you, then choose a new one.": ["Ilagay ang kasalukuyan mong password upang kumpirmahing ikaw ito, pagkatapos ay pumili ng bago.", "Ibutang an yana mo nga password basi kumpirmahon nga ikaw ini, katapos pagpili hin bag-o."],
    "Use at least 8 characters.": ["Gumamit ng hindi bababa sa 8 character.", "Gumamit hin diri maminos 8 nga karakter."],
    "Resident tools": ["Mga tool para sa residente", "Mga tool para ha residente"],
    "Stay prepared": ["Manatiling handa", "Magpabilin nga andam"],
    "Keep your emergency plan ready and follow official MDRRMO updates.": ["Ihanda ang iyong plano para sa emerhensiya at sundin ang mga opisyal na update ng MDRRMO.", "Andama an imo plano ha emerhensya ngan sundon an opisyal nga mga update han MDRRMO."],
    "Review essential supplies and readiness.": ["Suriin ang mahahalagang kagamitan at kahandaan.", "Usisaha an importante nga mga suplay ngan pag-andam."],
    "Evacuation center details": ["Mga detalye ng sentro ng paglikas", "Mga detalye han sentro han pagbakwit"],
    "No facility photo has been provided for this center.": ["Walang ibinigay na larawan ng pasilidad para sa sentrong ito.", "Waray iginhatag nga retrato han pasilidad para hini nga sentro."],
    "Listed contact": ["Nakalistang contact", "Nakalista nga contact"],
    "Availability": ["Availability", "Pagkaada"],
    "Not updated live. Call the listed contact and follow your barangay’s instructions.": ["Hindi ina-update nang real-time. Tawagan ang nakalistang contact at sundin ang mga tagubilin ng iyong barangay.", "Diri live nga gin-a-update. Tawagi an nakalista nga contact ngan sundon an mga instruksyon han iyo barangay."],
    "Conditions at your selected location": ["Kondisyon sa napili mong lokasyon", "Kahimtang ha pinili mo nga lokasyon"],
    "7-day forecast": ["7-araw na pagtataya", "Tagna para ha 7 ka adlaw"],
    "Daily highs, lows, and rain chance": ["Pang-araw-araw na pinakamataas at pinakamababang temperatura at posibilidad ng ulan", "Adlaw-adlaw nga pinakahitaas ngan pinakubos nga temperatura ngan posibilidad han uran"],
    "Temperature · °C": ["Temperatura · °C", "Temperatura · °C"],
    "Update password": ["I-update ang password", "I-update an password"],
    "No stored sensor readings were found for": ["Walang nahanap na nakaimbak na reading ng sensor para sa", "Waray nakit-an nga gintipigan nga reading han sensor para ha"],
    "this report period": ["panahong ito ng ulat", "ini nga panahon han report"],
    "Rate of change": ["Bilis ng pagbabago", "Kadasig han pagbag-o"],
    "Recent alerts": ["Mga kamakailang babala", "Bag-o la nga mga pahibaro"],
    "No alerts to display": ["Walang maipapakitang mga babala", "Waray maipapakita nga mga pahibaro"],
    "There are no alert records available for this report.": ["Walang available na tala ng babala para sa ulat na ito.", "Waray available nga rekord han pahibaro para hini nga report."],
    "Recent sign-in activity": ["Kamakailang aktibidad ng pag-sign in", "Bag-o la nga aktibidad han pag-sign in"],
    "RESIDENT ACCOUNT": ["ACCOUNT NG RESIDENTE", "ACCOUNT HAN RESIDENTE"],
    "Resident details": ["Mga detalye ng residente", "Mga detalye han residente"],
    "Profile information and recent account activity": ["Impormasyon ng profile at kamakailang aktibidad ng account", "Impormasyon han profile ngan bag-o la nga aktibidad han account"],
    "Email address": ["Email address", "Email address"],
    "Username": ["Pangalan ng gumagamit", "Username"],
    "SMS readiness": ["Kahandaan sa SMS", "Pagkaandam para ha SMS"],
    "Admin alerts are sent when the station passes its offline interval.": ["Nagpapadala ng mga babala sa admin kapag lumampas ang istasyon sa itinakdang offline interval.", "Nagpapadara hin mga pahibaro ha admin kon malapas han estasyon an gintakda nga offline interval."],
    "Admin account": ["Account ng admin", "Account han admin"],
    "Message to broadcast": ["Mensahe para sa broadcast", "Mensahe para ha broadcast"],
    "Level 1 · Green": ["Antas 1 · GREEN", "Level 1 · GREEN"],
    "Level 2": ["Antas 2", "Level 2"],
    "The iProg shared sender supports Globe/TM, DITO, and GOMO. Smart/TNT numbers need an approved custom sender name and supported route; individual sends check this before submission.": ["Sinusuportahan ng shared sender ng iProg ang Globe/TM, DITO, at GOMO. Kailangan ng aprubadong pasadyang sender name at suportadong ruta ang mga numero ng Smart/TNT; sinusuri ito bago ipadala ang bawat mensahe.", "Ginsusuportahan han shared sender han iProg an Globe/TM, DITO, ngan GOMO. Kinahanglan hin aprobado nga pinili nga sender name ngan suportado nga ruta an mga numero han Smart/TNT; ginsususi ini antes ipadara an tagsa nga mensahe."],
    "Queue acceptance does not confirm handset delivery. Shared iProg sender IDs do not support Smart/TNT; those networks require an approved custom sender name configured on the server as": ["Hindi pinatutunayan ng pagtanggap sa pila na naihatid ang mensahe sa telepono. Hindi sinusuportahan ng shared sender ID ng iProg ang Smart/TNT; kailangan ng aprubadong pasadyang sender name na naka-configure sa server bilang", "Diri nagpapamatuod an pagkarawat ha pila nga naihatid an mensahe ha telepono. Diri ginsusuportahan han shared sender ID han iProg an Smart/TNT; kinahanglan hin aprobado nga pinili nga sender name nga naka-configure ha server sugad nga"],
    "Family evacuation plan": ["Plano ng paglikas ng pamilya", "Plano han pagbakwit han pamilya"],
    "marker color": ["kulay ng marker", "kolor han marka"],
    "Sensor & internet availability": ["Availability ng sensor at internet", "Pagkaada han sensor ngan internet"],
    "Bars show real sensor packets received per interval, not estimated uptime.": ["Ipinapakita ng mga bar ang aktuwal na packet ng sensor na natanggap bawat interval, hindi tinatayang uptime.", "Iginpapakita han mga bar an tinuod nga mga packet han sensor nga nakarawat ha tagsa nga interval, diri banabana nga uptime."],
    "Internet now:": ["Internet ngayon:", "Internet yana:"],
    "Historical internet status is unavailable because the system does not store a network status history.": ["Hindi available ang makasaysayang status ng internet dahil hindi nag-iimbak ang system ng kasaysayan ng status ng network.", "Diri available an daan nga kahimtang han internet kay diri nagtitirok an sistema hin kasaysayan han kahimtang han network."],
    "Resident-submitted reports": ["Mga ulat na isinumite ng residente", "Mga report nga iginpasa han residente"],
    "at or above": ["o mas mataas", "o mas hitaas"],
    "Acknowledged": ["Nakumpirma", "Ginkumpirma"],
    "Developer": ["Tagapagpaunlad", "Parahimo"]
  };

  const originalText = new WeakMap();
  const renderedText = new WeakMap();
  const originalAttributes = new WeakMap();
  const renderedAttributes = new WeakMap();
  let language = "en";

  const isSupported = (value) => value === "en" || value === "tl" || value === "war";
  const translated = (value, locale) => {
    if (locale === "en") return value;
    const pair = phrases[value] || supplementalPhrases[value];
    return pair ? pair[locale === "tl" ? 0 : 1] : value;
  };

  function translateValue(value, locale) {
    const exact = translated(value, locale);
    if (exact !== value || locale === "en") return exact;

    let match = value.match(/^(?:Alert Level|ALERT LEVEL)\s+([123])\s*[·—-]\s*(GREEN|YELLOW|RED)(?:\s*(?:[·—-]\s*)?(\d+(?:\.\d+)?\s*cm)(?:\s+(and above|and below))?)?$/i);
    if (match) {
      const level = `${translated("Alert Level", locale)} ${match[1]}`;
      let direction = "";
      if (match[4]) {
        direction = locale === "tl"
          ? (match[4] === "and above" ? "pataas" : "pababa")
          : (match[4] === "and above" ? "ngan sobra" : "ngan ubos");
      }
      const extent = match[3] ? ` · ${match[3]}${direction ? ` ${direction}` : ""}` : "";
      return `${level} · ${match[2].toUpperCase()}${extent}`;
    }

    match = value.match(/^Alert Level\s+([123])\s*[·—-]$/i);
    if (match) return `${translated("Alert Level", locale)} ${match[1]} ·`;

    match = value.match(/^No stored sensor readings were found for (.+)\.$/);
    if (match) return `${translated("No stored sensor readings were found for", locale)} ${translated(match[1], locale)}.`;

    match = value.match(/^(\d+) published notices$/i);
    if (match) return locale === "tl"
      ? `${match[1]} nailathalang anunsyo`
      : `${match[1]} nga nailathala nga pahibaro`;

    match = value.match(/^Showing (\d+)-(\d+) of (\d+) notices$/i);
    if (match) return locale === "tl"
      ? `Ipinapakita ang ${match[1]}–${match[2]} sa ${match[3]} anunsyo`
      : `Iginpapakita an ${match[1]}–${match[2]} ha ${match[3]} nga pahibaro`;

    match = value.match(/^Showing all (\d+) centers$/i);
    if (match) return locale === "tl"
      ? `Ipinapakita ang lahat ng ${match[1]} sentro`
      : `Iginpapakita an ngatanan nga ${match[1]} nga sentro`;

    match = value.match(/^©\s*(\d{4})\s+Municipality of Dulag, Leyte\.$/);
    if (match) return `© ${match[1]} ${translated("Municipality of Dulag, Leyte.", locale)}`;

    match = value.match(/^(.+?)\s+·\s+(MDRRMO Admin Portal|Daguitan Flood Monitor|Dulag, Leyte)$/);
    if (match) {
      const title = translated(match[1], locale);
      if (title !== match[1]) return `${title} · ${match[2]}`;
    }

    match = value.match(/^(\d+(?:\.\d+)?\s*cm)\s*[·-]\s*last recorded$/i);
    if (match) return `${match[1]} · ${translated("Last recorded", locale)}`;

    match = value.match(/^(Current trend:\s*)(.+)$/i);
    if (match) return `${translated("Current trend", locale)}: ${translated(match[2], locale)}`;

    match = value.match(/^(Last recorded · not live:\s*)(.+)$/i);
    if (match) return `${translated("Last recorded", locale)} · ${translated("not live", locale)}: ${translated(match[2], locale)}`;

    match = value.match(/^([↑↓→])\s*(Rising|Falling|Steady|Stable|Unavailable)$/i);
    if (match) return `${match[1]} ${translated(match[2], locale)}`;

    match = value.match(/^(Current alert status:)\s*(.+)$/i);
    if (match) return `${translated("Current alert status:", locale)} ${translated(match[2], locale)}`;

    match = value.match(/^(Last recorded alert status:)\s*(.+?)(\.\s*This is historical data and may not reflect current river conditions\.)$/i);
    if (match) return `${translated("Last recorded alert status:", locale)} ${translated(match[2], locale)}. ${translated("This is historical data and may not reflect current river conditions.", locale)}`;

    match = value.match(/^(Current alert level:|Last saved alert level:)\s*(.+)$/i);
    if (match) return `${translated(match[1].replace(/:$/, ""), locale)}: ${translated(match[2], locale)}`;

    match = value.match(/^(ALERT LEVEL [123] · (?:GREEN|YELLOW|RED) WARNING) · What to do now$/i);
    if (match) return `${translated(match[1], locale)} · ${translated("What to do now", locale)}`;

    match = value.match(/^For Barangay\s+(.+)$/i);
    if (match) return `${translated("For Barangay", locale)} ${match[1]}`;

    match = value.match(/^Hourly temperature forecast:\s*(.+)$/i);
    if (match) return `${translated("Hourly temperature forecast", locale)}: ${match[1].replace(/^Now(?=:)/, translated("Now", locale))}`;

    match = value.match(/^(.+?):\s*(\d+(?:\.\d+)?) degrees,\s*(.+),\s*wind\s+(\d+(?:\.\d+)?) kilometers per hour$/i);
    if (match) return `${translated(match[1], locale)}: ${match[2]} ${translated("degrees", locale)}, ${translated(match[3], locale)}, ${translated("Wind", locale).toLowerCase()} ${match[4]} ${translated("kilometers per hour", locale)}`;

    match = value.match(/^Rain chance\s+(.+)$/i);
    if (match) return `${translated("Rain chance", locale)} ${match[1]}`;

    match = value.match(/^(\d+)\s+seconds ago$/i);
    if (match) return locale === "tl" ? `${match[1]} segundo ang nakalipas` : `${match[1]} segundo na an naglabay`;

    match = value.match(/^(\d+)m\s+(\d+)s ago$/i);
    if (match) return locale === "tl"
      ? `${match[1]} min ${match[2]} seg ang nakalipas`
      : `${match[1]} min ${match[2]} seg na an naglabay`;

    match = value.match(/^(\d+)\s+kilometers per hour$/i);
    if (match) return locale === "tl" ? `${match[1]} kilometro kada oras` : `${match[1]} kilometro kada oras`;

    if (value === "just now") return locale === "tl" ? "ngayon lang" : "bag-o la";

    return value;
  }

  function shouldSkipText(node) {
    const parent = node.parentElement;
    return !parent || Boolean(parent.closest("script, style, noscript, textarea, [data-home-language-select], [data-home-language-exclude], [translate='no']"));
  }

  function translateTextNode(node) {
    if (shouldSkipText(node)) return;
    const current = node.nodeValue || "";
    let source = originalText.get(node);
    if (source === undefined || current !== renderedText.get(node)) {
      source = current;
      originalText.set(node, source);
    }

    const match = source.match(/^(\s*)([\s\S]*?)(\s*)$/);
    if (!match) return;
    const output = `${match[1]}${translateValue(match[2], language)}${match[3]}`;
    renderedText.set(node, output);
    if (current !== output) node.nodeValue = output;
  }

  function translateAttribute(element, attribute) {
    let attributes = originalAttributes.get(element);
    let rendered = renderedAttributes.get(element);
    if (!attributes) {
      attributes = new Map();
      originalAttributes.set(element, attributes);
    }
    if (!rendered) {
      rendered = new Map();
      renderedAttributes.set(element, rendered);
    }

    const current = element.getAttribute(attribute);
    if (current === null) return;
    let source = attributes.get(attribute);
    if (source === undefined || current !== rendered.get(attribute)) {
      source = current;
      attributes.set(attribute, source);
    }
    const output = translateValue(source, language);
    rendered.set(attribute, output);
    if (current !== output) element.setAttribute(attribute, output);
  }

  function translateSubtree(root) {
    if (root.nodeType === Node.TEXT_NODE) {
      translateTextNode(root);
      return;
    }
    if (root.nodeType !== Node.ELEMENT_NODE && root.nodeType !== Node.DOCUMENT_NODE) return;

    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    let node;
    while ((node = walker.nextNode())) translateTextNode(node);

    const elements = root.nodeType === Node.ELEMENT_NODE
      ? [root, ...root.querySelectorAll("[aria-label], [aria-description], [placeholder], [title], [alt]")]
      : Array.from(root.querySelectorAll("[aria-label], [aria-description], [placeholder], [title], [alt]"));
    elements.forEach((element) => {
      ["aria-label", "aria-description", "placeholder", "title", "alt"].forEach((attribute) => {
        if (element.hasAttribute(attribute)) translateAttribute(element, attribute);
      });
    });
  }

  function languageName(locale) {
    return locale === "tl" ? "Tagalog" : locale === "war" ? "Waray-Waray" : "English";
  }

  function setStatus(message) {
    if (status) status.textContent = message;
  }

  function updatePickerState() {
    selectors.forEach((select) => {
      select.value = language;
    });

    pickers.forEach((picker) => {
      const current = picker.querySelector("[data-home-language-current]");
      if (current) current.textContent = languageName(language);

      picker.querySelectorAll("[data-home-language-option]").forEach((option) => {
        const selected = option.dataset.homeLanguageOption === language;
        option.setAttribute("aria-selected", String(selected));
        option.tabIndex = selected ? 0 : -1;
      });
    });
  }

  function closePicker(picker, restoreFocus) {
    const trigger = picker.querySelector("[data-home-language-trigger]");
    const menu = picker.querySelector(".home-language-picker__menu");
    if (!trigger || !menu || menu.hidden) return;
    menu.hidden = true;
    trigger.setAttribute("aria-expanded", "false");
    if (picker.classList.contains("home-language-picker--topbar") || picker.classList.contains("home-language-picker--resident")) {
      (picker.closest(".topbar") || topbar)?.classList.remove("is-language-picker-open");
    }
    if (restoreFocus) trigger.focus();
  }

  function openPicker(picker) {
    pickers.forEach((otherPicker) => {
      if (otherPicker !== picker) closePicker(otherPicker, false);
    });

    const trigger = picker.querySelector("[data-home-language-trigger]");
    const menu = picker.querySelector(".home-language-picker__menu");
    if (!trigger || !menu) return;
    menu.hidden = false;
    trigger.setAttribute("aria-expanded", "true");
    if (picker.classList.contains("home-language-picker--topbar") || picker.classList.contains("home-language-picker--resident")) {
      (picker.closest(".topbar") || topbar)?.classList.add("is-language-picker-open");
    }

    const options = Array.from(picker.querySelectorAll("[data-home-language-option]"));
    (options.find((option) => option.dataset.homeLanguageOption === language) || options[0])?.focus();
  }

  window.DAGUITAN_TRANSLATE = (value) => typeof value === "string" ? translateValue(value, language) : value;

  function setLanguage(nextLanguage, announce) {
    if (!isSupported(nextLanguage)) return;
    language = nextLanguage;
    document.documentElement.lang = language;
    document.documentElement.dataset.homeLanguage = language;
    updatePickerState();
    translateSubtree(document.head);
    translateSubtree(document.body);
    window.dispatchEvent(new CustomEvent("daguitan-language-change", { detail: { language } }));

    if (announce) {
      try {
        window.localStorage.setItem(storageKey, language);
        setStatus(translated(`Language set to ${languageName(language)}.`, language));
      } catch (error) {
        console.warn("The homepage language preference could not be saved.", error);
        setStatus(translated("Language changed for this visit only because browser storage is unavailable.", language));
      }

    }
  }

  pickers.forEach((picker) => {
    const trigger = picker.querySelector("[data-home-language-trigger]");
    const menu = picker.querySelector(".home-language-picker__menu");
    const options = Array.from(picker.querySelectorAll("[data-home-language-option]"));
    if (!trigger || !menu || !options.length) return;

    trigger.addEventListener("click", () => {
      if (menu.hidden) openPicker(picker);
      else closePicker(picker, false);
    });

    trigger.addEventListener("keydown", (event) => {
      if (!["ArrowDown", "ArrowUp", "Enter", " "].includes(event.key)) return;
      event.preventDefault();
      if (menu.hidden) openPicker(picker);
      else closePicker(picker, false);
    });

    options.forEach((option) => {
      option.addEventListener("click", () => {
        setLanguage(option.dataset.homeLanguageOption, true);
        closePicker(picker, true);
      });
    });

    menu.addEventListener("keydown", (event) => {
      const currentIndex = options.indexOf(document.activeElement);
      let nextIndex = currentIndex;

      if (event.key === "ArrowDown") nextIndex = (currentIndex + 1) % options.length;
      else if (event.key === "ArrowUp") nextIndex = (currentIndex - 1 + options.length) % options.length;
      else if (event.key === "Home") nextIndex = 0;
      else if (event.key === "End") nextIndex = options.length - 1;
      else if (event.key === "Escape") {
        event.preventDefault();
        closePicker(picker, true);
        return;
      } else if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        options[currentIndex]?.click();
        return;
      } else {
        return;
      }

      event.preventDefault();
      options.forEach((option, index) => {
        option.tabIndex = index === nextIndex ? 0 : -1;
      });
      options[nextIndex]?.focus();
    });
  });

  document.addEventListener("pointerdown", (event) => {
    pickers.forEach((picker) => {
      if (!picker.contains(event.target)) closePicker(picker, false);
    });
  });

  document.addEventListener("focusin", (event) => {
    pickers.forEach((picker) => {
      if (!picker.contains(event.target)) closePicker(picker, false);
    });
  });

  let savedLanguage = "en";
  try {
    const stored = window.localStorage.getItem(storageKey);
    if (isSupported(stored)) savedLanguage = stored;
  } catch (error) {
    console.warn("The saved language preference could not be read.", error);
    setStatus(translated("Could not read the saved language preference; English will be used.", "en"));
  }

  selectors.forEach((select) => {
    select.addEventListener("change", () => setLanguage(select.value, true));
  });

  setLanguage(savedLanguage, false);

  const observer = new MutationObserver((records) => {
    records.forEach((record) => {
      if (record.type === "characterData") translateTextNode(record.target);
      if (record.type === "attributes") translateAttribute(record.target, record.attributeName);
      record.addedNodes?.forEach((node) => translateSubtree(node));
    });
  });
  observer.observe(document.body, {
    attributes: true,
    attributeFilter: ["aria-label", "aria-description", "placeholder", "title", "alt"],
    characterData: true,
    childList: true,
    subtree: true
  });

  window.addEventListener("storage", (event) => {
    if (event.key === storageKey && isSupported(event.newValue)) setLanguage(event.newValue, false);
  });
})();
