<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions Panel</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 10px; background: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
        .error { color: red; margin-top: 10px; }
        .loading { font-style: italic; margin-top: 10px; }
    </style>
</head>
<body>
    <h3>Invoices & Transactions !!</h3>
    <div id="status" class="loading">Waiting for email from Pipedrive...</div>
    <table id="txn-table" style="display:none;">
        <thead>
            <tr>
                <th>Type</th>
                <th>ID</th>
                <th>Amount</th>
                <th>Status</th>
                <th>Date</th>
                <th>Link</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>

    <script>
         console.log("wdwdwd:");
        // Listen for context from Pipedrive
        window.addEventListener('message', function(event) {
            console.log("Message received from Pipedrive:", event.data);
            if (event.data && event.data.context && event.data.context.person) {
                let person = event.data.context.person;
                let email = person.primary_email;

                if (!email) {
                    document.getElementById('status').innerText = "No email found for this person.";
                    return;
                }

                document.getElementById('status').innerText = "Loading data for " + email + "...";

                // Fetch transactions from Laravel backend
                fetch(`/transactions/${encodeURIComponent(email)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.error) {
                            document.getElementById('status').innerText = "Error: " + data.error;
                            return;
                        }

                        let tbody = document.querySelector('#txn-table tbody');
                        tbody.innerHTML = '';

                        data.forEach(row => {
                            let tr = document.createElement('tr');
                            tr.innerHTML = `
                                <td>${row.type}</td>
                                <td>${row.id}</td>
                                <td>${(row.amount/100).toFixed(2)}</td>
                                <td>${row.status}</td>
                                <td>${new Date(row.created * 1000).toLocaleDateString()}</td>
                                <td>${row.link ? `<a href="${row.link}" target="_blank">View</a>` : '-'}</td>
                            `;
                            tbody.appendChild(tr);
                        });

                        document.getElementById('txn-table').style.display = 'table';
                        document.getElementById('status').innerText = "";
                    })
                    .catch(err => {
                        document.getElementById('status').innerText = "Failed to load data.";
                        console.error(err);
                    });
            }
        }, false);
    </script>
</body>
</html>
