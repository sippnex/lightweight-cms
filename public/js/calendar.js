(() => {
  const WEEKDAYS = ["Mo", "Di", "Mi", "Do", "Fr", "Sa", "So"];
  const MONTHS = [
    "Januar",
    "Februar",
    "März",
    "April",
    "Mai",
    "Juni",
    "Juli",
    "August",
    "September",
    "Oktober",
    "November",
    "Dezember",
  ];

  function parseEvents() {
    const raw = Array.isArray(window.CMS_EVENTS) ? window.CMS_EVENTS : [];
    return raw
      .map((event) => {
        const date = new Date(`${event.date}T12:00:00`);
        if (Number.isNaN(date.getTime())) {
          return null;
        }
        return {
          date,
          dateKey: event.date,
          title: event.title || "Termin",
          location: event.location || "",
        };
      })
      .filter(Boolean)
      .sort((a, b) => a.date - b.date);
  }

  function sameDay(a, b) {
    return (
      a.getFullYear() === b.getFullYear() &&
      a.getMonth() === b.getMonth() &&
      a.getDate() === b.getDate()
    );
  }

  function formatLongDate(date) {
    return date.toLocaleDateString("de-DE", {
      weekday: "long",
      day: "numeric",
      month: "long",
      year: "numeric",
    });
  }

  function formatShortDate(date) {
    return date.toLocaleDateString("de-DE", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
    });
  }

  function startOfMonth(year, month) {
    return new Date(year, month, 1, 12);
  }

  function mondayIndex(date) {
    return (date.getDay() + 6) % 7;
  }

  function eventsOnDay(events, date) {
    return events.filter((event) => sameDay(event.date, date));
  }

  function eventsInMonth(events, year, month) {
    return events.filter(
      (event) => event.date.getFullYear() === year && event.date.getMonth() === month,
    );
  }

  function upcomingEvents(events, fromDate, limit) {
    const start = new Date(fromDate);
    start.setHours(0, 0, 0, 0);
    const upcoming = events.filter((event) => event.date >= start);
    return typeof limit === "number" ? upcoming.slice(0, limit) : upcoming;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);
  }

  function renderEventList(events, emptyText) {
    if (events.length === 0) {
      return `<p class="calendar-empty">${emptyText}</p>`;
    }

    return `
      <ul class="calendar-event-list">
        ${events
          .map(
            (event) => `
          <li>
            <time datetime="${event.dateKey}">${formatShortDate(event.date)}</time>
            <div>
              <strong>${escapeHtml(event.title)}</strong>
              ${event.location ? `<span class="calendar-location">${escapeHtml(event.location)}</span>` : ""}
            </div>
          </li>
        `,
          )
          .join("")}
      </ul>
    `;
  }

  function mountCalendar(root, allEvents) {
    const compact = root.hasAttribute("data-calendar-compact");
    const upcomingLimit = Number(root.dataset.upcomingLimit || (compact ? "4" : "0"));
    const moreHref = root.dataset.moreHref || "";
    const today = new Date();
    today.setHours(12, 0, 0, 0);

    let viewYear = today.getFullYear();
    let viewMonth = today.getMonth();
    let selected = new Date(today);

    const monthEventsNow = eventsInMonth(allEvents, viewYear, viewMonth);
    if (monthEventsNow.length === 0) {
      const next = allEvents.find((event) => event.date >= today) || allEvents[0];
      if (next) {
        viewYear = next.date.getFullYear();
        viewMonth = next.date.getMonth();
        selected = new Date(next.date);
      }
    }

    function render() {
      const first = startOfMonth(viewYear, viewMonth);
      const leading = mondayIndex(first);
      const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
      const monthLabel = `${MONTHS[viewMonth]} ${viewYear}`;
      const selectedEvents = eventsOnDay(allEvents, selected);
      const monthEvents = eventsInMonth(allEvents, viewYear, viewMonth);
      const upcoming = upcomingEvents(allEvents, today, upcomingLimit || undefined);

      const cells = [];
      for (let i = 0; i < leading; i += 1) {
        cells.push('<div class="calendar-cell is-empty" aria-hidden="true"></div>');
      }

      for (let day = 1; day <= daysInMonth; day += 1) {
        const date = new Date(viewYear, viewMonth, day, 12);
        const dayEvents = eventsOnDay(allEvents, date);
        const isToday = sameDay(date, today);
        const isSelected = sameDay(date, selected);
        const hasEvents = dayEvents.length > 0;
        const classes = [
          "calendar-day",
          isToday ? "is-today" : "",
          isSelected ? "is-selected" : "",
          hasEvents ? "has-events" : "",
        ]
          .filter(Boolean)
          .join(" ");

        const label = hasEvents
          ? `${day}. ${MONTHS[viewMonth]} ${viewYear}, ${dayEvents.length} Termin${dayEvents.length === 1 ? "" : "e"}`
          : `${day}. ${MONTHS[viewMonth]} ${viewYear}`;

        cells.push(`
          <button
            type="button"
            class="${classes}"
            data-day="${day}"
            aria-pressed="${isSelected ? "true" : "false"}"
            aria-label="${label}"
          >
            <span class="calendar-day-number">${day}</span>
            ${hasEvents ? '<span class="calendar-day-dot" aria-hidden="true"></span>' : ""}
          </button>
        `);
      }

      root.innerHTML = `
        <div class="calendar" data-compact="${compact ? "true" : "false"}">
          <section class="calendar-panel calendar-panel--month" aria-labelledby="${root.id}-month">
            <div class="calendar-toolbar">
              <button type="button" class="calendar-nav" data-nav="prev" aria-label="Vorheriger Monat">
                ‹
              </button>
              <h3 class="calendar-month" id="${root.id}-month">${monthLabel}</h3>
              <button type="button" class="calendar-nav" data-nav="next" aria-label="Nächster Monat">
                ›
              </button>
            </div>

            <div class="calendar-grid" role="grid" aria-labelledby="${root.id}-month">
              ${WEEKDAYS.map((day) => `<div class="calendar-weekday" role="columnheader">${day}</div>`).join("")}
              ${cells.join("")}
            </div>
          </section>

          <div class="calendar-panels">
            <section class="calendar-panel calendar-details" aria-live="polite">
              <h4 class="calendar-details-title">${formatLongDate(selected)}</h4>
              ${renderEventList(selectedEvents, "An diesem Tag sind keine Termine geplant.")}
            </section>

            <section class="calendar-panel calendar-side">
              <h4 class="calendar-details-title">
                ${compact ? "Nächste Termine" : `Termine im ${MONTHS[viewMonth]}`}
              </h4>
              ${
                compact
                  ? renderEventList(upcoming, "Aktuell keine kommenden Termine.")
                  : renderEventList(monthEvents, "In diesem Monat sind keine Termine geplant.")
              }
              ${
                compact && moreHref
                  ? `<p class="calendar-more"><a class="text-link" href="${escapeHtml(moreHref)}">Alle Termine ansehen</a></p>`
                  : ""
              }
            </section>
          </div>
        </div>
      `;

      root.querySelector('[data-nav="prev"]').addEventListener("click", () => {
        const previous = new Date(viewYear, viewMonth - 1, 1, 12);
        viewYear = previous.getFullYear();
        viewMonth = previous.getMonth();
        selected = startOfMonth(viewYear, viewMonth);
        render();
      });

      root.querySelector('[data-nav="next"]').addEventListener("click", () => {
        const next = new Date(viewYear, viewMonth + 1, 1, 12);
        viewYear = next.getFullYear();
        viewMonth = next.getMonth();
        selected = startOfMonth(viewYear, viewMonth);
        render();
      });

      root.querySelectorAll(".calendar-day").forEach((button) => {
        button.addEventListener("click", () => {
          selected = new Date(viewYear, viewMonth, Number(button.dataset.day), 12);
          render();
        });
      });
    }

    render();
  }

  function init() {
    const events = parseEvents();
    document.querySelectorAll("[data-calendar]").forEach((root, index) => {
      if (!root.id) {
        root.id = `calendar-${index + 1}`;
      }
      mountCalendar(root, events);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
