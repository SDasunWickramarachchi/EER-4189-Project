<section class="dash-card" id="trajectory" aria-labelledby="tj-title">

    <div class="dash-head">
        <div>
            <h2 id="tj-title">Booking &amp; Conversion<br>Trajectory</h2>
            <p class="dash-sub" id="tj-sub">Inquiry volume progression vs. confirmed bookings</p>
        </div>
        <div class="tj-tabs" role="tablist" aria-label="Chart period">
            <button type="button" class="tj-tab active" role="tab" aria-selected="true" data-period="monthly">Monthly</button>
            <button type="button" class="tj-tab" role="tab" aria-selected="false" data-period="weekly">Weekly</button>
            <button type="button" class="tj-tab" role="tab" aria-selected="false" data-period="quarterly">Quarterly</button>
        </div>
    </div>

    <div class="tj-chart">
        <svg id="tj-svg" viewBox="0 0 800 240" preserveAspectRatio="none" role="img"
             aria-label="Inquiries and confirmed bookings over time"></svg>
        <p class="tj-empty" id="tj-empty" hidden>No data for this period yet.</p>
    </div>
    <div class="tj-axis" id="tj-axis"></div>

    <ul class="tj-legend">
        <li><i class="dot dot-a" aria-hidden="true"></i>Inquiries received</li>
        <li><i class="dot dot-b" aria-hidden="true"></i>Bookings confirmed</li>
    </ul>

    <p class="dash-note" id="tj-note" hidden></p>
</section>