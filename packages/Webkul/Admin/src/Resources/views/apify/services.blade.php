<script>
    function handleCategoryActor() {
        document.getElementById('actorInputContainer').innerHTML = `
                <label style='display:block;margin-bottom:4px;'>ShopUrl</label>
                <input id='shopUrlInput' type='text' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' placeholder='Nhập ShopUrl...' value='https://angsibike.en.alibaba.com/' />
                <label style='display:block;margin-bottom:4px;'>Page start <span style='color:#888;'>(optional)</span></label>
                <input id='pageStartInput' type='number' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' value='1' />
                <label style='display:block;margin-bottom:4px;'>Page end <span style='color:#888;'>(optional)</span></label>
                <input id='pageEndInput' type='number' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' value='20' />
                <label style='display:block;margin-bottom:4px;'>Delay min (ms) <span style='color:#888;'>(optional)</span></label>
                <input id='delayMinInput' type='number' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' value='500' />
                <label style='display:block;margin-bottom:4px;'>Delay max (ms) <span style='color:#888;'>(optional)</span></label>
                <input id='delayMaxInput' type='number' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' value='1000' />
                <label style='display:block;margin-bottom:4px;'>Max Requests per Crawl <span style='color:#888;'>(optional)</span></label>
                <input id='maxRequestsInput' type='number' style='width:100%;margin-bottom:12px;padding:8px;border-radius:4px;border:1px solid #ccc;' value='50000' />
            `;
    }

    function handleAlibabaActor() {
        let html =
            `<label style='display:block;margin-bottom:4px;'>Product URLs</label><div id='alibabaUrlsScroll' style='max-height:288px;overflow-y:auto;margin-bottom:8px;'><div id='alibabaUrlsContainer'></div></div><button type='button' id='addAlibabaUrlBtn' style='margin-bottom:12px;padding:6px 12px;border-radius:4px;border:1px solid #ccc;background:#f3f3f3;cursor:pointer;'>Add</button>`;
        document.getElementById('actorInputContainer').innerHTML = html;
        let container = document.getElementById('alibabaUrlsContainer');

        function addAlibabaUrlInput(value = '') {
            let div = document.createElement('div');
            div.style.display = 'flex';
            div.style.marginBottom = '8px';
            div.innerHTML =
                `<input type='text' class='alibaba-url-input' style='flex:1;padding:8px;border-radius:4px;border:1px solid #ccc;height:40px;' placeholder='Paste Alibaba product URL...' value='${value}' /><button type='button' class='removeAlibabaUrlBtn' style='margin-left:8px;width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:6px;border:1px solid #ccc;background:#ffeaea;cursor:pointer;'><svg width='20' height='20' fill='none' viewBox='0 0 20 20'><path d='M5 5l10 10m0-10L5 15' stroke='#d00' stroke-width='2' stroke-linecap='round'/></svg></button>`;
            div.querySelector('.removeAlibabaUrlBtn').onclick = function() {
                div.remove();
            };
            container.appendChild(div);
        }
        addAlibabaUrlInput();
        document.getElementById('addAlibabaUrlBtn').onclick = function() {
            addAlibabaUrlInput();
        };
    }

    function handleInaxActor() {
        let html =
            `<label style='display:block;margin-bottom:4px;'>Product URLs</label><div id='inaxUrlsScroll' style='max-height:288px;overflow-y:auto;margin-bottom:8px;'><div id='inaxUrlsContainer'></div></div><button type='button' id='addInaxUrlBtn' style='margin-bottom:12px;padding:6px 12px;border-radius:4px;border:1px solid #ccc;background:#f3f3f3;cursor:pointer;'>Add</button>`;
        document.getElementById('actorInputContainer').innerHTML = html;
        let container = document.getElementById('inaxUrlsContainer');

        function addInaxUrlInput(value = '') {
            let div = document.createElement('div');
            div.style.display = 'flex';
            div.style.marginBottom = '8px';
            div.innerHTML =
                `<input type='text' class='inax-url-input' style='flex:1;padding:8px;border-radius:4px;border:1px solid #ccc;height:40px;' placeholder='Paste Inax product URL...' value='${value}' /><button type='button' class='removeInaxUrlBtn' style='margin-left:8px;width:40px;height:40px;display:flex;align-items:center;justify-content:center;border-radius:6px;border:1px solid #ccc;background:#ffeaea;cursor:pointer;'><svg width='20' height='20' fill='none' viewBox='0 0 20 20'><path d='M5 5l10 10m0-10L5 15' stroke='#d00' stroke-width='2' stroke-linecap='round'/></svg></button>`;
            div.querySelector('.removeInaxUrlBtn').onclick = function() {
                div.remove();
            };
            container.appendChild(div);
        }
        addInaxUrlInput();
        document.getElementById('addInaxUrlBtn').onclick = function() {
            addInaxUrlInput();
        };
    }

    function startCrawlCategory(token) {
        let shopUrl = document.getElementById('shopUrlInput') ? document.getElementById('shopUrlInput').value : '';
        let pageStart = document.getElementById('pageStartInput') ? parseInt(document.getElementById('pageStartInput')
            .value) : undefined;
        let pageEnd = document.getElementById('pageEndInput') ? parseInt(document.getElementById('pageEndInput')
            .value) : undefined;
        let delayMin = document.getElementById('delayMinInput') ? parseInt(document.getElementById('delayMinInput')
            .value) : undefined;
        let delayMax = document.getElementById('delayMaxInput') ? parseInt(document.getElementById('delayMaxInput')
            .value) : undefined;
        let maxRequests = document.getElementById('maxRequestsInput') ? parseInt(document.getElementById(
            'maxRequestsInput').value) : undefined;
        if (!shopUrl) {
            alert('Vui lòng nhập ShopUrl!');
            return;
        }
        fetch('https://api.apify.com/v2/acts/MC2I3B7Ypepecj2AQ/runs?token=' + token, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    shopUrl: shopUrl,
                    pageStart: pageStart,
                    pageEnd: pageEnd,
                    delayMin: delayMin,
                    delayMax: delayMax,
                    maxRequestsPerCrawl: maxRequests
                })
            })
            .then(res => res.json())
            .then(data => alert(
                'Đã chạy thành công!\nVui lòng đợi giây lát để cập nhật dữ liệu.\nRun ID: ' + (data.data && data
                    .data.id ? data.data.id : JSON.stringify(data))))
            .catch(e => alert('Lỗi khi gọi API: ' + e));
    }

    function startCrawlAlibaba(token) {
        let urlInputs = document.querySelectorAll('.alibaba-url-input');
        let urls = Array.from(urlInputs).map(i => i.value.trim()).filter(Boolean);
        if (urls.length === 0) {
            alert('Vui lòng nhập ít nhất 1 Product URL!');
            return;
        }
        fetch('https://api.apify.com/v2/acts/gCNsnFU0PGCnHKSTi/runs?token=' + token, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    productUrls: urls
                })
            })
            .then(res => res.json())
            .then(data => alert(
                'Đã chạy thành công!\nVui lòng đợi giây lát để cập nhật dữ liệu.\nRun ID: ' + (data.data && data
                    .data.id ? data.data.id : JSON.stringify(data))))
            .catch(e => alert('Lỗi khi gọi API: ' + e));
    }

    function startCrawlInax(token) {
        let urlInputs = document.querySelectorAll('.inax-url-input');
        let urls = Array.from(urlInputs).map(i => i.value.trim()).filter(Boolean);
        if (urls.length === 0) {
            alert('Vui lòng nhập ít nhất 1 Product URL!');
            return;
        }
        fetch('https://api.apify.com/v2/acts/AAEj5j1Dc63Iwo58V/runs?token=' + token, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    productUrls: urls
                })
            })
            .then(res => res.json())
            .then(data => alert(
                'Đã chạy thành công!\nVui lòng đợi giây lát để cập nhật dữ liệu.\nRun ID: ' + (data.data && data
                    .data.id ? data.data.id : JSON.stringify(data))))
            .catch(e => alert('Lỗi khi gọi API: ' + e));
    }
    document.addEventListener('click', function(e) {
        // Dropdown Actor
        if (e.target && e.target.id === 'actorDropdownBtn') {
            let list = document.getElementById('actorDropdownList');
            list.style.display = (list.style.display === 'block') ? 'none' : 'block';
            return;
        }
        // Chọn Actor: Cào sản phẩm theo url danh mục
        if (e.target && e.target.classList.contains('actor-option')) {
            const actor = e.target.getAttribute('data-actor');
            document.getElementById('actorDropdownLabel').innerText = e.target.innerText;
            document.getElementById('actorDropdownList').style.display = 'none';
            if (actor === 'category') {
                handleCategoryActor();
            } else if (actor === 'alibaba') {
                handleAlibabaActor();
            } else if (actor === 'inax') {
                handleInaxActor();
            }
            return;
        }
        // Bắt đầu crawl
        if (e.target && e.target.id === 'btnStartCrawl') {
            let token = document.getElementById('modalActors').getAttribute('data-apify-token');
            let actor = document.getElementById('actorDropdownLabel').innerText;
            if (actor === 'Cào sản phẩm theo url danh mục') {
                startCrawlCategory(token);
            } else if (actor === 'Alibaba 1 hoặc Nhiều URL') {
                startCrawlAlibaba(token);
            } else if (actor === 'Inax 1 hoặc Nhiều URL') {
                startCrawlInax(token);
            } else {
                alert('Vui lòng chọn Actor!');
            }
            document.getElementById('modalActors').style.display = 'none';
            return;
        }
    });
</script>
