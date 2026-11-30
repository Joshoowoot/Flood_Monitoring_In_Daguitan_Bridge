(() => {
  "use strict";

  const scene = document.getElementById("wxScene");
  const rainBack = document.getElementById("wxRainBack");
  const rainFront = document.getElementById("wxRainFront");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const localHour = new Intl.DateTimeFormat("en-US", {
    timeZone: "Asia/Manila",
    hour: "2-digit",
    hourCycle: "h23",
  });

  const WEATHER_THEMES = new Set(["sunny", "partly-cloudy", "cloudy", "fog", "drizzle", "rainy", "heavy-rain", "storm"]);
  const RAIN_THEMES = new Set(["drizzle", "rainy", "heavy-rain", "storm"]);
  let currentTheme = scene?.dataset.theme || "cloudy";
  let rainBuilt = false;

  function updateDaylight() {
    if (!scene) return;
    const hour = Number(localHour.format(new Date()));
    scene.dataset.time = hour < 6 || hour >= 18 ? "night" : "day";
  }

  function rainIntensity(theme) {
    if (theme === "drizzle") return { back: 40, front: 60, speed: [1.4, 2.1] };
    if (theme === "rainy") return { back: 65, front: 105, speed: [1.1, 1.7] };
    if (theme === "heavy-rain") return { back: 85, front: 125, speed: [0.8, 1.3] };
    if (theme === "storm") return { back: 95, front: 145, speed: [0.65, 1.05] };
    return { back: 0, front: 0, speed: [1, 1] };
  }

  function buildRain(theme) {
    if (!rainBack || !rainFront || reducedMotion) return;
    rainBack.replaceChildren();
    rainFront.replaceChildren();
    if (!RAIN_THEMES.has(theme)) {
      rainBuilt = true;
      return;
    }

    const cfg = rainIntensity(theme);
    const mk = (layer, count, sizeRange) => {
      for (let i = 0; i < count; i += 1) {
        const drop = document.createElement("span");
        const size = sizeRange[0] + Math.random() * (sizeRange[1] - sizeRange[0]);
        drop.style.left = `${Math.random() * 100}%`;
        drop.style.width = `${Math.max(0.8, size / 18)}px`;
        drop.style.height = `${size}px`;
        const dur = cfg.speed[0] + Math.random() * (cfg.speed[1] - cfg.speed[0]);
        drop.style.animationDuration = `${dur}s`;
        drop.style.animationDelay = `${Math.random() * dur}s`;
        layer.appendChild(drop);
      }
    };

    mk(rainBack, cfg.back, [14, 22]);
    mk(rainFront, cfg.front, [22, 34]);
    rainBuilt = true;
  }

  function applyTheme(theme) {
    if (!scene || !theme) return;
    const changed = theme !== currentTheme;
    currentTheme = theme;
    scene.dataset.theme = theme;
    if (changed || !rainBuilt) buildRain(theme);
  }

  function weatherTheme(weather) {
    const code = Number(weather.weather_code);
    const wind = Number(weather.wind_kmh);
    if (code >= 95 || (wind >= 63 && code >= 51 && code <= 82)) return "storm";
    if ([65, 67, 82].includes(code)) return "heavy-rain";
    if (WEATHER_THEMES.has(weather.theme)) return weather.theme;
    return "cloudy";
  }

  function updateCard(weather) {
    if (!weather) return;
    const theme = weatherTheme(weather);
    const set = (id, text) => {
      const el = document.getElementById(id);
      if (el) el.textContent = text;
    };
    const windDir = weather.wind_dir ? ` ${weather.wind_dir}` : "";
    set("wxCardTemp", `${Number(weather.temp_c)}°`);
    set("wxCardCond", weather.condition || "—");
    set("wxCardHumidity", `${Number(weather.humidity)}%`);
    set("wxCardRain", `${Number(weather.rainfall_mm).toFixed(1)} mm`);
    set("wxCardWind", `${Number(weather.wind_kmh)} km/h${windDir}`);
    set("wxCardFeels", `${Number(weather.feels_like_c != null ? weather.feels_like_c : weather.temp_c)}°`);
    set("wxCardChance", `${Number(weather.rain_chance || 0)}%`);
    set("wxCardCloud", `${Number(weather.cloud_pct || 0)}%`);
    set("wxCardPressure", `${Number(weather.pressure_hpa || 1013)} hPa`);
    setCompass(weather.wind_dir);
    set("wxCardSource", weather.source || "");
    setMeter("wxHumidityDial", weather.humidity);
    setMeter("wxChanceDial", weather.rain_chance);
    setMeter("wxCloudDial", weather.cloud_pct);
    const updated = document.getElementById("wxCardUpdated");
    if (updated) {
      if (weather.retrieved_at_iso) updated.dateTime = weather.retrieved_at_iso;
      else updated.removeAttribute("datetime");
      updateWeatherAge();
    }
    document.querySelectorAll(".weather-card__icon").forEach((icon) => {
      icon.dataset.theme = theme;
    });
    renderWeek(Array.isArray(weather.forecast) ? weather.forecast : []);
    renderHourly(Array.isArray(weather.hourly_forecast) ? weather.hourly_forecast : []);
  }

  function updateWeatherAge() {
    const updated = document.getElementById("wxCardUpdated");
    if (!updated) return;
    const fetchedAt = Date.parse(updated.dateTime || "");
    if (!Number.isFinite(fetchedAt)) {
      updated.textContent = "Update time unavailable";
      return;
    }

    const totalSeconds = Math.max(0, Math.floor((Date.now() - fetchedAt) / 1000));
    if (totalSeconds < 5) {
      updated.textContent = "just now";
    } else if (totalSeconds < 60) {
      updated.textContent = `${totalSeconds} seconds ago`;
    } else {
      const minutes = Math.floor(totalSeconds / 60);
      const seconds = totalSeconds % 60;
      updated.textContent = `${minutes}m ${seconds}s ago`;
    }
  }

  function setMeter(id, value) {
    const meter = document.getElementById(id);
    if (!meter) return;
    const percent = Math.max(0, Math.min(100, Number(value) || 0));
    meter.style.setProperty("--meter", `${percent}%`);
  }

  function setCompass(direction) {
    const compass = document.getElementById("wxWindCompass");
    if (!compass) return;
    const directions = ["N", "NNE", "NE", "ENE", "E", "ESE", "SE", "SSE", "S", "SSW", "SW", "WSW", "W", "WNW", "NW", "NNW"];
    const normalized = String(direction || "N").toUpperCase();
    const index = directions.indexOf(normalized);
    compass.textContent = index < 0 ? "N" : directions[index];
    compass.style.setProperty("--direction", `${Math.max(0, index) * 22.5}deg`);
  }

  const forecastIconPaths = {
    sunny: ["M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z", "M12 2v3m0 14v3M4.93 4.93l2.12 2.12m9.9 9.9 2.12 2.12M2 12h3m14 0h3M4.93 19.07l2.12-2.12m9.9-9.9 2.12-2.12"],
    "partly-cloudy": ["M12 3v2m-5.66.34 1.42 1.42M4 11h2", "M6 17h11a4 4 0 0 0 .4-8 6.1 6.1 0 0 0-11.7 1.4A3.3 3.3 0 0 0 6 17Z"],
    cloudy: ["M6 17h11a4 4 0 0 0 .4-8 6.1 6.1 0 0 0-11.7 1.4A3.3 3.3 0 0 0 6 17Z"],
    fog: ["M6 16h11a4 4 0 0 0 .4-8 6.1 6.1 0 0 0-11.7 1.4A3.3 3.3 0 0 0 6 16Z", "M4 19h15m-13 3h12"],
    rain: ["M6 15h11a4 4 0 0 0 .4-8A6.1 6.1 0 0 0 5.7 8.4 3.3 3.3 0 0 0 6 15Z", "m8 18-1 2m6-2-1 2m6-2-1 2"],
    storm: ["M6 14h11a4 4 0 0 0 .4-8A6.1 6.1 0 0 0 5.7 7.4 3.3 3.3 0 0 0 6 14Z", "m13 14-3 5h4l-2 4"],
  };

  function forecastTheme(condition) {
    const text = String(condition || "").toLowerCase();
    if (/thunder|storm/.test(text)) return "storm";
    if (/rain|drizzle|shower/.test(text)) return "rain";
    if (/fog|mist|haze/.test(text)) return "fog";
    if (/partly|mostly sunny/.test(text)) return "partly-cloudy";
    if (/clear|sunny/.test(text)) return "sunny";
    return "cloudy";
  }

  function createForecastIcon(condition) {
    const svgNS = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(svgNS, "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    svg.setAttribute("focusable", "false");
    svg.classList.add("wx-now__forecast-icon");
    svg.dataset.theme = forecastTheme(condition);

    forecastIconPaths[svg.dataset.theme].forEach((pathData) => {
      const path = document.createElementNS(svgNS, "path");
      path.setAttribute("d", pathData);
      svg.appendChild(path);
    });
    return svg;
  }

  function createRainChanceIcon() {
    const svgNS = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(svgNS, "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("fill", "none");
    svg.setAttribute("stroke", "currentColor");
    svg.setAttribute("stroke-width", "1.8");
    svg.setAttribute("stroke-linecap", "round");
    svg.setAttribute("stroke-linejoin", "round");
    svg.setAttribute("aria-hidden", "true");
    svg.setAttribute("focusable", "false");
    const droplet = document.createElementNS(svgNS, "path");
    droplet.setAttribute("d", "M12 3.5s6 7 6 11a6 6 0 1 1-12 0c0-4 6-11 6-11Z");
    const highlight = document.createElementNS(svgNS, "path");
    highlight.setAttribute("d", "M9 15a3 3 0 0 0 3 3");
    svg.append(droplet, highlight);
    return svg;
  }

  function shortCondition(value) {
    const labels = {
      Thunderstorm: "Storm",
      "Thunderstorm with hail": "Hail",
      "Violent rain showers": "Showers",
      "Rain showers": "Showers",
      "Depositing rime fog": "Fog",
      "Mainly clear": "Clear",
      "Partly cloudy": "Partly",
      "Light drizzle": "Drizzle",
      "Dense drizzle": "Drizzle",
      "Slight rain": "Rain",
      "Heavy rain": "Rain",
    };
    return labels[value] || value || "—";
  }

  function renderWeek(forecast) {
    const root = document.getElementById("wxWeek");
    if (!root) return;
    const days = root.querySelector(".wx-now__days") || root.querySelector(".wx-week__days");
    if (!days) return;
    if (!forecast.length) {
      root.hidden = true;
      days.replaceChildren();
      return;
    }
    root.hidden = false;
    days.replaceChildren(
      ...forecast.slice(0, 7).map((day, index) => {
        const article = document.createElement("article");
        article.className = `wx-now__day${index === 0 ? " is-today" : ""}`;
        article.title = day.condition || "";

        const label = document.createElement("p");
        label.className = "wx-now__dlabel";
        label.textContent = day.label || (index === 0 ? "Today" : "Day");

        const cond = document.createElement("p");
        cond.className = "wx-now__dcond";
        cond.textContent = shortCondition(day.condition);

        const high = document.createElement("p");
        high.className = "wx-now__dhi";
        high.textContent = `${Number(day.temp_max)}°`;

        const low = document.createElement("p");
        low.className = "wx-now__dlo";
        low.textContent = `${Number(day.temp_min)}°`;

        const rain = document.createElement("p");
        rain.className = "wx-now__drain";
        rain.textContent = `${Number(day.rain_chance || 0)}%`;

        const temperatures = document.createElement("div");
        temperatures.className = "wx-now__temperatures";
        temperatures.append(high, low);
        rain.setAttribute("aria-label", `Rain chance ${rain.textContent}`);
        rain.replaceChildren(createRainChanceIcon(), document.createTextNode(rain.textContent));
        article.append(label, createForecastIcon(day.condition), cond, temperatures, rain);
        return article;
      })
    );
  }

  function decorateInitialResidentForecast() {
    if (!document.body.classList.contains("resident-dashboard")) return;
    document.querySelectorAll(".resident-dashboard__weather .wx-now__day").forEach((article) => {
      const condition = article.querySelector(".wx-now__dcond")?.textContent || article.title;
      const currentIcon = article.querySelector(".wx-now__forecast-icon");
      if (currentIcon) currentIcon.replaceWith(createForecastIcon(condition));
    });
  }

  function renderHourly(forecast) {
    const root = document.getElementById("wxHourly");
    const chart = document.getElementById("wxHourlyChart");
    const track = document.getElementById("wxHourlyTrack");
    if (!root || !chart || !track) return;
    if (!forecast.length) {
      root.hidden = true;
      chart.replaceChildren();
      track.replaceChildren();
      return;
    }

    const samples = forecast.slice(0, 8);
    const values = samples.map((hour) => Number(hour.temp_c) || 0);
    const low = Math.min(...values);
    const high = Math.max(...values);
    const span = Math.max(high - low, 2);
    const left = 20;
    const right = 780;
    const points = samples.map((hour, index) => ({
      x: left + (samples.length === 1 ? 0 : (index / (samples.length - 1)) * (right - left)),
      y: 112 - ((Number(hour.temp_c) - low) / span) * 70,
    }));
    const svgNS = "http://www.w3.org/2000/svg";
    const svgElement = (name, attributes) => {
      const element = document.createElementNS(svgNS, name);
      Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
      return element;
    };
    const linePath = points.map((point, index) => `${index ? "L" : "M"}${point.x},${point.y}`).join(" ");
    const areaPath = `${linePath} L${points[points.length - 1].x},132 L${points[0].x},132 Z`;
    const label = samples.map((hour) => `${hour.label || "—"}: ${Number(hour.temp_c)}°`).join(", ");

    chart.replaceChildren();
    chart.setAttribute("aria-label", `Hourly temperature forecast: ${label}`);
    [48, 82, 116].forEach((y) => chart.appendChild(svgElement("path", {
      d: `M16 ${y}H784`,
      class: "wx-hourly__gridline",
    })));
    chart.appendChild(svgElement("path", { d: areaPath, class: "wx-hourly__area" }));
    chart.appendChild(svgElement("path", { d: linePath, class: "wx-hourly__line" }));
    points.forEach((point, index) => {
      const temperature = svgElement("text", {
        x: point.x,
        y: Math.max(22, point.y - 14),
        class: "wx-hourly__temperature",
        "text-anchor": "middle",
      });
      temperature.textContent = `${Number(samples[index].temp_c)}°`;
      chart.appendChild(temperature);
      chart.appendChild(svgElement("circle", {
        cx: point.x,
        cy: point.y,
        r: index === 0 ? 4.5 : 3.5,
        class: `wx-hourly__point${index === 0 ? " is-current" : ""}`,
      }));
    });

    const weatherSymbols = {
      sunny: "☀",
      "partly-cloudy": "◐",
      cloudy: "☁",
      fog: "≋",
      drizzle: "☂",
      rainy: "☂",
      storm: "☂",
    };
    track.replaceChildren(...samples.map((hour) => {
      const item = document.createElement("div");
      item.className = "wx-hourly__item";
      item.setAttribute("role", "listitem");
      item.setAttribute("aria-label", `${hour.label || "Forecast"}: ${Number(hour.temp_c)} degrees, ${hour.condition || "conditions unavailable"}, wind ${Number(hour.wind_kmh || 0)} kilometers per hour`);

      const symbol = document.createElement("span");
      symbol.className = "wx-hourly__symbol";
      symbol.setAttribute("aria-hidden", "true");
      symbol.textContent = weatherSymbols[hour.theme] || "☁";

      const wind = document.createElement("span");
      wind.className = "wx-hourly__wind";
      wind.textContent = `${Number(hour.wind_kmh || 0)} km/h`;

      const time = document.createElement("span");
      time.className = "wx-hourly__time";
      time.textContent = hour.label || "—";

      item.append(symbol, wind, time);
      return item;
    }));
    root.hidden = false;
  }

  function applyWeather(weather) {
    if (!weather) return;
    const theme = weatherTheme(weather);
    applyTheme(theme);
    if (scene) {
      const wind = Number(weather.wind_kmh);
      scene.dataset.wind = Number.isFinite(wind) && wind >= 40 ? "strong" : "calm";
      const directions = ["N", "NNE", "NE", "ENE", "E", "ESE", "SE", "SSE", "S", "SSW", "SW", "WSW", "W", "WNW", "NW", "NNW"];
      const directionIndex = directions.indexOf(String(weather.wind_dir || "").toUpperCase());
      const windSpeed = Number.isFinite(wind) ? Math.max(0, wind) : 0;
      const drift = directionIndex < 0 ? 0 : -Math.sin(directionIndex * Math.PI / 8) * Math.min(12, windSpeed * 0.12);
      scene.style.setProperty("--rain-drift-x", `${drift.toFixed(2)}vw`);
      scene.dataset.cloudDirection = drift < -0.1 ? "west" : "east";
      scene.dataset.weatherState = String(weather.source || "").indexOf("Open-Meteo") === 0 ? "ready" : "fallback";
    }
    updateCard(weather);
  }

  window.DaguitanWeather = {
    apply: applyWeather,
    theme: () => currentTheme,
  };

  decorateInitialResidentForecast();
  const initial = window.DAGUITAN?.weather;
  if (initial) applyWeather(initial);
  else if (scene) buildRain(currentTheme);
  updateDaylight();
  updateWeatherAge();
  window.setInterval(updateWeatherAge, 1000);
  window.setInterval(updateDaylight, 60_000);
})();
