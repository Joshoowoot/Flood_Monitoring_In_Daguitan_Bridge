(() => {
  "use strict";

  const storageKey = "daguitan-home-language";
  const selectors = Array.from(document.querySelectorAll("[data-home-language-select]"));
  const status = document.querySelector("[data-home-language-status]");
  if (!selectors.length) return;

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
    "ALERT LEVEL 1 — GREEN": ["ANTAS NG BABALA 1 — BERDE (GREEN)", "ALERT LEVEL 1 — BERDE (GREEN)"],
    "ALERT LEVEL 2 — YELLOW": ["ANTAS NG BABALA 2 — DILAW (YELLOW)", "ALERT LEVEL 2 — DILAW (YELLOW)"],
    "ALERT LEVEL 3 — RED": ["ANTAS NG BABALA 3 — PULA (RED)", "ALERT LEVEL 3 — PULA (RED)"],
    "Alert Level 1 · Green Warning": ["Alert Level 1 · Berdeng Babala", "Alert Level 1 · Berde nga Babala"],
    "Alert Level 2 · Yellow Warning": ["Alert Level 2 · Dilaw na Babala", "Alert Level 2 · Dilaw nga Babala"],
    "Alert Level 3 · Red Warning": ["Alert Level 3 · Pulang Babala", "Alert Level 3 · Pula nga Babala"],
    "ALERT LEVEL 1 · GREEN WARNING": ["ANTAS NG BABALA 1 · BERDENG BABALA", "ALERT LEVEL 1 · BERDE NGA BABALA"],
    "ALERT LEVEL 2 · YELLOW WARNING": ["ANTAS NG BABALA 2 · DILAW NA BABALA", "ALERT LEVEL 2 · DILAW NGA BABALA"],
    "ALERT LEVEL 3 · RED WARNING": ["ANTAS NG BABALA 3 · PULANG BABALA", "ALERT LEVEL 3 · PULA NGA BABALA"],
    "Below Alert Level 1": ["Mas mababa sa Alert Level 1", "Ubos han Alert Level 1"],
    "GREEN": ["BERDE (GREEN)", "BERDE (GREEN)"],
    "YELLOW": ["DILAW (YELLOW)", "DILAW (YELLOW)"],
    "RED": ["PULA (RED)", "PULA (RED)"],
    "GREEN WARNING": ["BERDENG BABALA (GREEN WARNING)", "BERDE NGA BABALA (GREEN WARNING)"],
    "YELLOW WARNING": ["DILAW NA BABALA (YELLOW WARNING)", "DILAW NGA BABALA (YELLOW WARNING)"],
    "RED WARNING": ["PULANG BABALA (RED WARNING)", "PULA NGA BABALA (RED WARNING)"],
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
    "Forced evacuation is under the direction of authorized local authorities. The two-minute warning siren protocol requires MDRRMO approval before any automatic activation.": [
      "Ang mga awtorisadong lokal na awtoridad ang mag-uutos ng sapilitang paglikas. Kailangan muna ng pag-apruba ng MDRRMO bago awtomatikong patunugin ang dalawang-minutong sirena ng babala.",
      "An awtorisado nga lokal nga mga awtoridad an magtutugon han pinirit nga pagbakwit. Kinahanglan anay an pag-apruba han MDRRMO antes awtomatiko nga patunugon an sirena hin duha ka minuto."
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
    "Alert Level 1 (Green Warning) requires preparedness and monitoring. Barangay announcements should be made through loudspeakers.": [
      "Nangangailangan ang Alert Level 1 (Berdeng Babala) ng paghahanda at patuloy na pagsubaybay. Dapat mag-anunsyo ang barangay sa pamamagitan ng loudspeaker.",
      "Kinahanglan magin andam ngan padayon nga magbantay ha Alert Level 1 (Berde nga Babala). Kinahanglan magpahibaro an barangay pinaagi hin loudspeaker."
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
    "Alert Level 2 (Yellow Warning) requires pre-emptive evacuation of households in flood-prone areas.": [
      "Nangangailangan ang Alert Level 2 (Dilaw na Babala) ng maagang paglikas ng mga pamilyang nasa lugar na binabaha.",
      "Kinahanglan bumakwit hin temprano an mga panimalay ha mga lugar nga nababaha kon Alert Level 2 (Dilaw nga Babala)."
    ],
    "Floodwater has reached the yellow marking.": ["Umabot na sa dilaw na marka ang tubig-baha.", "Naabot na han tubig-baha an dilaw nga marka."],
    "Carry out pre-emptive evacuation if your household is in a flood-prone area.": ["Lumikas nang maaga kung nakatira ang inyong pamilya sa lugar na binabaha.", "Bumakwit hin temprano kon naukoy an iyo panimalay ha lugar nga nababaha."],
    "Follow barangay loudspeaker announcements and authorized local instructions.": ["Sundin ang mga anunsyo sa loudspeaker ng barangay at mga tagubilin ng awtorisadong lokal na opisyal.", "Sunda an mga pahibaro han barangay pinaagi hin loudspeaker ngan an mga sugo han awtorisado nga lokal nga mga opisyal."],
    "Alert Level 3 (Red Warning) requires forced evacuation under the direction of authorized local authorities.": [
      "Nangangailangan ang Alert Level 3 (Pulang Babala) ng sapilitang paglikas sa pangunguna ng mga awtorisadong lokal na awtoridad.",
      "Kinahanglan an pinirit nga pagbakwit ha pagdumara han awtorisado nga lokal nga mga awtoridad kon Alert Level 3 (Pula nga Babala)."
    ],
    "Floodwater has reached the red marking.": ["Umabot na sa pulang marka ang tubig-baha.", "Naabot na han tubig-baha an pula nga marka."],
    "The two-minute warning siren protocol requires MDRRMO approval before any automatic activation.": [
      "Kailangan muna ng pag-apruba ng MDRRMO bago awtomatikong patunugin ang dalawang-minutong sirena ng babala.",
      "Kinahanglan anay an pag-apruba han MDRRMO antes awtomatiko nga patunugon an sirena hin duha ka minuto."
    ],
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
    "Forced evacuation is directed by authorized local authorities. The two-minute warning siren requires MDRRMO approval before automatic activation.": [
      "Ang mga awtorisadong lokal na awtoridad ang mag-uutos ng sapilitang paglikas. Kailangan ng pag-apruba ng MDRRMO bago awtomatikong patunugin ang dalawang-minutong sirena.",
      "An awtorisado nga lokal nga mga awtoridad an magtutugon han pinirit nga pagbakwit. Kinahanglan an pag-apruba han MDRRMO antes awtomatiko nga patunugon an sirena hin duha ka minuto."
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
    "Language set to English.": ["Wika ay itinakda sa English.", "Yinaknan ginbutang ha English."],
    "Language set to Tagalog.": ["Wika ay itinakda sa Tagalog.", "Yinaknan ginbutang ha Tagalog."],
    "Language set to Waray-Waray.": ["Wika ay itinakda sa Waray-Waray.", "Yinaknan ginbutang ha Waray-Waray."],
    "Language changed for this visit only because browser storage is unavailable.": ["Wika para sa pagbisitang ito lamang dahil hindi available ang storage ng browser.", "Yinaknan para la hini nga pagbisita kay waray makuha an storage han browser."],
    "Could not read the saved language preference; English will be used.": ["Hindi mabasa ang naka-save na wika; English ang gagamitin.", "Diri nabasa an gintipigan nga yinaknan; English an gagamiton."]
  };

  const weatherConditions = {
    "Clear sky": ["Maaliwalas", "Matin-aw an langit"],
    "Mainly clear": ["Kadalasang maaliwalas", "Kasagaran matin-aw an langit"],
    "Mostly clear": ["Kadalasang maaliwalas", "Kasagaran matin-aw an langit"],
    "Partly cloudy": ["Bahagyang maulap", "May pipira nga dampog"],
    "Overcast": ["Makapal ang ulap", "Madampog"],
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
    "Sun": ["Lin", "Dom"]
  };

  const originalText = new WeakMap();
  const renderedText = new WeakMap();
  const originalAttributes = new WeakMap();
  const renderedAttributes = new WeakMap();
  let language = "en";

  const isSupported = (value) => value === "en" || value === "tl" || value === "war";
  const translated = (value, locale) => {
    if (locale === "en") return value;
    const pair = phrases[value] || weatherConditions[value];
    return pair ? pair[locale === "tl" ? 0 : 1] : value;
  };

  function translateValue(value, locale) {
    const exact = translated(value, locale);
    if (exact !== value || locale === "en") return exact;

    let match = value.match(/^(\d+(?:\.\d+)?\s*cm)\s*[·-]\s*last recorded$/i);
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
    return !parent || Boolean(parent.closest("script, style, noscript, textarea, select, option, [data-home-language-exclude]"));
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
      ? [root, ...root.querySelectorAll("[aria-label], [aria-description], [placeholder], [title]")]
      : Array.from(root.querySelectorAll("[aria-label], [aria-description], [placeholder], [title]"));
    elements.forEach((element) => {
      ["aria-label", "aria-description", "placeholder", "title"].forEach((attribute) => {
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

  function setLanguage(nextLanguage, announce) {
    if (!isSupported(nextLanguage)) return;
    language = nextLanguage;
    document.documentElement.lang = language;
    selectors.forEach((select) => {
      select.value = language;
    });
    translateSubtree(document.body);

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

  let savedLanguage = "en";
  try {
    const stored = window.localStorage.getItem(storageKey);
    if (isSupported(stored)) savedLanguage = stored;
  } catch (error) {
    console.warn("The saved homepage language preference could not be read.", error);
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
    attributeFilter: ["aria-label", "aria-description", "placeholder", "title"],
    characterData: true,
    childList: true,
    subtree: true
  });

  window.addEventListener("storage", (event) => {
    if (event.key === storageKey && isSupported(event.newValue)) setLanguage(event.newValue, false);
  });
})();
