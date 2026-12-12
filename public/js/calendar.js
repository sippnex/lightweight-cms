(() => {
  // Dates follow the page language. Texts come translated from the data-calendar-texts attribute
  // (calendar_texts() in core/helpers.php). These defaults apply if a theme view omits it.
  const LANG = document.documentElement.lang || "en";
  const DEFAULT_TEXTS = {
    event: "Event",
    dayOne: ":date, :count event",
    dayMany: ":date, :count events",
    prevMonth: "Previous month",
    nextMonth: "Next month",
    noneOnDay: "No events are planned on this day.",
    upcoming: "Upcoming events",
    inMonth: "Events in :month",
    noneUpcoming: "There are currently no upcoming events.",
    noneInMonth: "No events are planned this month.",
    viewAll: "View all events",
  };

  function formatDate(date, options) {
    return date.toLocaleDateString(LANG, options);
  }

  // Monday to Sunday (2024-01-01 was a Monday).
  const WEEKDAYS = Array.from({ length: 7 }, (_, i) =>
    formatDate(new Date(2024, 0, 1 + i, 12), { weekday: "short" }),
  );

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
          title: event.title || "",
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
    return formatDate(date, { weekday: "long", day: "numeric", month: "long", year: "numeric" });
  }

  function formatShortDate(date) {
    return formatDate(date, { dateStyle: "medium" });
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

  function renderEventList(events, emptyText, texts) {
    if (events.length === 0) {
      return `<p class="calendar-empty">${escapeHtml(emptyText)}</p>`;
    }

    return `
      <ul class="calendar-event-list">
        ${events
          .map(
            (event) => `
          <li>
            <time datetime="${event.dateKey}">${formatShortDate(event.date)}</time>
            <div>
              <strong>${escapeHtml(event.title || texts.event)}</strong>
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
    const texts = { ...DEFAULT_TEXTS, ...JSON.parse(root.dataset.calendarTexts || "{}") };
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
      const monthLabel = formatDate(first, { month: "long", year: "numeric" });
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

        const dateLabel = formatDate(date, { day: "numeric", month: "long", year: "numeric" });
        const label = hasEvents
          ? (dayEvents.length === 1 ? texts.dayOne : texts.dayMany)
              .replace(":date", dateLabel)
              .replace(":count", dayEvents.length)
          : dateLabel;

        cells.push(`
          <button
            type="button"
            class="${classes}"
            data-day="${day}"
            aria-pressed="${isSelected ? "true" : "false"}"
            aria-label="${escapeHtml(label)}"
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
              <button type="button" class="calendar-nav" data-nav="prev" aria-label="${escapeHtml(texts.prevMonth)}">
                ‹
              </button>
              <h3 class="calendar-month" id="${root.id}-month">${monthLabel}</h3>
              <button type="button" class="calendar-nav" data-nav="next" aria-label="${escapeHtml(texts.nextMonth)}">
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
              ${renderEventList(selectedEvents, texts.noneOnDay, texts)}
            </section>

            <section class="calendar-panel calendar-side">
              <h4 class="calendar-details-title">
                ${escapeHtml(compact ? texts.upcoming : texts.inMonth.replace(":month", formatDate(first, { month: "long" })))}
              </h4>
              ${
                compact
                  ? renderEventList(upcoming, texts.noneUpcoming, texts)
                  : renderEventList(monthEvents, texts.noneInMonth, texts)
              }
              ${
                compact && moreHref
                  ? `<p class="calendar-more"><a class="text-link" href="${escapeHtml(moreHref)}">${escapeHtml(texts.viewAll)}</a></p>`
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
