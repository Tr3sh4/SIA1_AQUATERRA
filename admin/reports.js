// Chart.js Data
const monthlyLabels = ['Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep'];
const monthlySales = [120000, 90000, 105000, 98000, 115000, 130000, 125000, 140000, 150000, 165000, 158000, 172000];
const monthlyProducts = [1200, 950, 1100, 1020, 1180, 1250, 1225, 1330, 1450, 1520, 1490, 1600];

const weeklyLabels = ['Week 1', 'Week 2', 'Week 3', 'Week 4', 'Week 5', 'Week 6', 'Week 7'];
const weeklySales = [15000, 16500, 14000, 17200, 16800, 18000, 19000];
const weeklyProducts = [150, 160, 145, 170, 165, 180, 195];

const dailyLabels = Array.from({ length: 30 }, (_, i) => {
  const date = new Date();
  date.setDate(date.getDate() - (29 - i));
  return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
});
const dailySales = Array.from({ length: 30 }, () => Math.floor(Math.random() * 1000) + 500);
const dailyProducts = dailySales.map(s => Math.floor(s / 10));

// Chart instances
let monthlyChart, weeklyChart, dailyChart;

function createMonthlyChart() {
  const ctx = document.getElementById('salesChart').getContext('2d');
  if (monthlyChart) monthlyChart.destroy();

  monthlyChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: monthlyLabels,
      datasets: [
        {
          label: 'Sales (₱)',
          data: monthlySales,
          fill: true,
          backgroundColor: 'rgba(76, 175, 80, 0.3)',  // green fill
          borderColor: 'rgba(76, 175, 80, 1)',        // green line
          borderWidth: 2,
          tension: 0,  // zigzag lines, no smoothing
          pointRadius: 4,
          pointHoverRadius: 6,
          yAxisID: 'y',
          order: 2,
        },
        {
          label: 'Products Sold',
          data: monthlyProducts,
          fill: true,
          backgroundColor: 'rgba(255, 193, 7, 0.3)',  // yellow fill
          borderColor: 'rgba(255, 193, 7, 1)',        // yellow line
          borderWidth: 2,
          tension: 0,  // zigzag lines, no smoothing
          pointRadius: 4,
          pointHoverRadius: 6,
          yAxisID: 'y1',
          order: 1,
        }
      ]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      scales: {
        y: {
          beginAtZero: true,
          position: 'left',
          ticks: {
            callback: value => `₱${value.toLocaleString()}`,
            color: '#4CAF50',
          },
          grid: {
            color: 'rgba(255,255,255,0.1)',
          }
        },
        y1: {
          beginAtZero: true,
          position: 'right',
          ticks: {
            color: '#FFC107',
          },
          grid: {
            drawOnChartArea: false,
          }
        },
        x: {
          ticks: {
            color: '#ccc',
          },
          grid: {
            color: 'rgba(255,255,255,0.05)',
          }
        }
      },
      plugins: {
        legend: {
          labels: {
            color: '#fff',
          }
        },
        tooltip: {
          callbacks: {
            label: context => {
              if (context.dataset.label === 'Sales (₱)') {
                return `₱${context.parsed.y.toLocaleString()}`;
              }
              return `${context.parsed.y.toLocaleString()} pcs`;
            }
          }
        }
      }
    }
  });

  const total = monthlyProducts.reduce((a, b) => a + b, 0);
  document.getElementById('monthly-products-sold').textContent = total.toLocaleString();
  document.getElementById('total-products-sold').textContent = total.toLocaleString();
}

function createWeeklyChart() {
  const ctx = document.getElementById('weeklySalesChart').getContext('2d');
  if (weeklyChart) weeklyChart.destroy();

  weeklyChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: weeklyLabels,
      datasets: [
        {
          label: 'Sales (₱)',
          type: 'line',
          data: weeklySales,
          backgroundColor: 'rgba(76, 175, 80, 0.3)',
          borderColor: 'rgba(76, 175, 80, 1)',
          borderWidth: 2,
          tension: 0.3,
          pointRadius: 4,
          pointHoverRadius: 6,
          yAxisID: 'y',
        },
        {
          label: 'Products Sold',
          type: 'bar',
          data: weeklyProducts,
          backgroundColor: 'rgba(255, 193, 7, 0.6)',
          borderColor: 'rgba(255, 193, 7, 1)',
          borderWidth: 1,
          yAxisID: 'y1',
        }
      ]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      stacked: false,
      scales: {
        y: {
          beginAtZero: true,
          position: 'left',
          ticks: {
            callback: value => `₱${value.toLocaleString()}`,
            color: '#4CAF50',
          },
          grid: {
            color: 'rgba(255,255,255,0.1)',
          }
        },
        y1: {
          beginAtZero: true,
          position: 'right',
          ticks: {
            color: '#FFC107',
          },
          grid: {
            drawOnChartArea: false,
          }
        },
        x: {
          ticks: {
            color: '#ccc',
          },
          grid: {
            color: 'rgba(255,255,255,0.05)',
          }
        }
      },
      plugins: {
        legend: {
          labels: {
            color: '#fff',
          }
        },
        tooltip: {
          callbacks: {
            label: context => {
              if (context.dataset.label === 'Sales (₱)') {
                return `₱${context.parsed.y.toLocaleString()}`;
              }
              return `${context.parsed.y.toLocaleString()} pcs`;
            }
          }
        }
      }
    }
  });

  const total = weeklyProducts.reduce((a, b) => a + b, 0);
  document.getElementById('weekly-products-sold').textContent = total.toLocaleString();
}

function createDailyChart() {
  const ctx = document.getElementById('dailySalesChart').getContext('2d');
  if (dailyChart) dailyChart.destroy();

  dailyChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: dailyLabels,
      datasets: [
        {
          label: 'Sales (₱)',
          data: dailySales,
          fill: true,
          backgroundColor: 'rgba(76, 175, 80, 0.3)',  // green fill
          borderColor: 'rgba(76, 175, 80, 1)',        // green line
          borderWidth: 2,
          tension: 0.3,
          pointRadius: 3,
          pointHoverRadius: 5,
          yAxisID: 'y',
        },
        {
          label: 'Products Sold',
          data: dailyProducts,
          fill: true,
          backgroundColor: 'rgba(255, 193, 7, 0.3)',  // yellow fill
          borderColor: 'rgba(255, 193, 7, 1)',        // yellow line
          borderWidth: 2,
          tension: 0.3,
          pointRadius: 3,
          pointHoverRadius: 5,
          yAxisID: 'y1',
        }
      ]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false,
      },
      scales: {
        y: {
          beginAtZero: true,
          position: 'left',
          ticks: {
            callback: value => `₱${value.toLocaleString()}`,
            color: '#4CAF50',
          },
          grid: {
            color: 'rgba(255,255,255,0.1)',
          }
        },
        y1: {
          beginAtZero: true,
          position: 'right',
          ticks: {
            color: '#FFC107',
          },
          grid: {
            drawOnChartArea: false,
          }
        },
        x: {
          ticks: {
            color: '#ccc',
          },
          grid: {
            color: 'rgba(255,255,255,0.05)',
          }
        }
      },
      plugins: {
        legend: {
          labels: {
            color: '#fff',
          }
        },
        tooltip: {
          callbacks: {
            label: context => {
              if (context.dataset.label === 'Sales (₱)') {
                return `₱${context.parsed.y.toLocaleString()}`;
              }
              return `${context.parsed.y.toLocaleString()} pcs`;
            }
          }
        }
      }
    }
  });

  const total = dailyProducts.reduce((a, b) => a + b, 0);
  document.getElementById('daily-products-sold').textContent = total.toLocaleString();
}

function switchView(view) {
  const views = ['monthly', 'weekly', 'daily'];
  views.forEach(v => {
    document.getElementById(`${v}-view`).style.display = v === view ? 'block' : 'none';
  });

  document.querySelectorAll('.view-btn').forEach(btn => {
    btn.classList.toggle('active', btn.textContent.toLowerCase() === view);
  });

  // Update total products sold when switching views
  if (view === 'monthly') {
    const total = monthlyProducts.reduce((a, b) => a + b, 0);
    document.getElementById('total-products-sold').textContent = total.toLocaleString();
  } else if (view === 'weekly') {
    const total = weeklyProducts.reduce((a, b) => a + b, 0);
    document.getElementById('total-products-sold').textContent = total.toLocaleString();
  } else if (view === 'daily') {
    const total = dailyProducts.reduce((a, b) => a + b, 0);
    document.getElementById('total-products-sold').textContent = total.toLocaleString();
  }
}

window.onload = () => {
  createMonthlyChart();
  createWeeklyChart();
  createDailyChart();
  switchView('monthly'); // Default view
};
