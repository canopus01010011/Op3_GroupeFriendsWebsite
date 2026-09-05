document.addEventListener("DOMContentLoaded", () => {
    fetchGames();
});

let gameChart = null;


function fetchGames() {
    fetch('getGame.php')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('gameCards');
            container.innerHTML = '';

            data.forEach(game => {
                const card = document.createElement('div');
                card.className = 'game-card';

                const name = document.createElement('span');
                name.innerText = game.game_name;
                name.style.flex = "1";

                const delButton = document.createElement('button');
                delButton.innerText = '❌';
                delButton.style.marginLeft = "10px";
                delButton.className = 'delete-btn';
                delButton.onclick = () => deleteGame(game.game_id);

                card.appendChild(name);
                card.appendChild(delButton);

                card.addEventListener('mouseenter', () => showChart(game));
                container.appendChild(card);

                const editButton = document.createElement('button');
editButton.innerText = '📝';
editButton.style.marginLeft = "8px";
editButton.className = 'delete-btn';
editButton.onclick = () => editGame(game);

card.appendChild(editButton);

            });

            if (data.length > 0) {
                document.getElementById("chartArea").style.display = "block";
                showChart(data[0]);
            } else {
                document.getElementById("chartArea").style.display = "none";
            }
        });
}


function deleteGame(gameId) {
    if (confirm("Are you sure you want to delete this game?")) {
        fetch('deleteGame.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'game_id=' + gameId
        })
        .then(res => res.text())
        .then(response => {
            if (response === "Deleted") {
                fetchGames();
            } else {
                alert("Failed to delete the game.");
            }
        });
    }
}


/*function fetchGames() {
    fetch('getGame.php')
        .then(res => res.json())
        .then(data => {
            const container = document.getElementById('gameCards');
            container.innerHTML = '';

            data.forEach(game => {
                const card = document.createElement('div');
                card.className = 'game-card';
                card.innerText = game.game_name;

                card.addEventListener('mouseenter', () => showChart(game));
                container.appendChild(card);
            });

            if (data.length > 0) {
                document.getElementById("chartArea").style.display = "block";
                showChart(data[0]);
            }
        });
}*/

function showChart(game) {
    const ctx = document.getElementById('gameChart').getContext('2d');
    if (gameChart) gameChart.destroy();

    gameChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Member 1', 'Member 2', 'Member 3', 'Member 4', 'Member 5', 'Member 6', 'Member 7'],
            datasets: [{
                label: game.game_name + ' Scores',
                data: [
                    game.souheil_score,
                    game.lilya_score,
                    game.nazim_score,
                    game.soumeya_score,
                    game.younesd_score,
                    game.wassim_score,
                    game.younes0_score
                ],
                backgroundColor: [
                    '#FF4C4C', '#FFD700', '#FF954C', '#4CAF50', '#FF4081', '#03A9F4', '#E040FB'
                ],
                borderRadius: 8
            }]
        },
        options: {
            plugins: {
                legend: { labels: { color: '#FFD700' } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    ticks: { color: '#fff' },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                },
                x: {
                    ticks: { color: '#FFD700' },
                    grid: { color: 'rgba(255,255,255,0.05)' }
                }
            }
        }
    });
}


function editGame(game) {
    document.getElementById('editGameId').value = game.game_id;
    document.getElementById('editGameName').value = game.game_name;
    document.getElementById('editSouheil').value = game.souheil_score;
    document.getElementById('editLilya').value = game.lilya_score;
    document.getElementById('editNazim').value = game.nazim_score;
    document.getElementById('editSoumaya').value = game.soumeya_score;
    document.getElementById('editYounesD').value = game.younesd_score;
    document.getElementById('editWassim').value = game.wassim_score;
    document.getElementById('editYounes0').value = game.younes0_score;
    document.getElementById('editPopup').style.display = 'flex';
}

function closeEditForm() {
    document.getElementById('editPopup').style.display = 'none';
}
