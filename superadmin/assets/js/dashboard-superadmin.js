document.addEventListener("DOMContentLoaded", () => {
  // Only initialize charts if we're on the dashboard page
  const isDashboard = document.querySelector('.dashboard-charts') !== null;
  if (!isDashboard) return;

  // Chart configurations
  const charts = [
    {
      id: "propertiesChart",
      label: "Properties",
      data: [30, 45, 20, 10],
      bg: "#4361ee",
      link: "properties.php"
    },
    {
      id: "listingChart",
      label: "Listings",
      data: [12, 19, 3, 5],
      bg: "#3f37c9",
      link: "listing-management.php"
    },
    {
      id: "reportsChart",
      label: "Reports",
      data: [15, 25, 35, 20],
      bg: "#4895ef",
      link: "report-analytics.php"
    },
    {
      id: "usersChart",
      label: "Users",
      data: [50, 40, 60, 80],
      bg: "#4cc9f0",
      link: "users.php"
    }
  ];

  charts.forEach(cfg => {
    const canvas = document.getElementById(cfg.id);
    if (!canvas) {
      console.warn(`Canvas element #${cfg.id} not found, skipping chart initialization`);
      return;
    }
    const ctx = canvas.getContext("2d");
    const chart = new Chart(ctx, {
      type: "bar",
      data: {
        labels: ["Q1", "Q2", "Q3", "Q4"],
        datasets: [{
          label: cfg.label,
          data: cfg.data,
          backgroundColor: cfg.bg + "99",
          borderColor: cfg.bg,
          borderWidth: 2,
          borderRadius: 6,
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          tooltip: { enabled: true }
        },
        onClick: () => {
          window.location.href = cfg.link;
        },
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  });
});