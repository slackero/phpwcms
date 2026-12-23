function adsPreviewPopup(title, boxw, boxh, buildBody) {
	var wh = boxh + 50;
	var ww = boxw + 30;
	var popup = window.open('', 'adsPreview', 'width=' + ww + ',height=' + wh + ',scrollbars=yes,resizable=yes');
	if (!popup || !popup.document) {
		return;
	}
	popup.opener = null;
	var doc = popup.document;
	doc.title = title;
	doc.head.innerHTML = '';
	doc.body.innerHTML = '';
	var style = doc.createElement('style');
	style.textContent = 'body{font-family:Verdana,Arial,Helvetica,sans-serif;font-size:11px;color:#000000;background-color:#FFFFFF;margin:0;padding:10px;text-align:center;}a{color:#000000;}';
	doc.head.appendChild(style);
	buildBody(doc);
	var closeP = doc.createElement('p');
	closeP.style.textAlign = 'center';
	var closeLink = doc.createElement('a');
	closeLink.href = '#';
	closeLink.textContent = 'close';
	closeLink.addEventListener('click', function (e) {
		e.preventDefault();
		popup.close();
	});
	closeP.appendChild(closeLink);
	closeP.appendChild(doc.createTextNode(' the popup.'));
	doc.body.appendChild(closeP);
}

function adsPreviewDimensions() {
	var boxw = parseInt(getFieldById('adcampaign_width').value, 10) || 0;
	var boxh = parseInt(getFieldById('adcampaign_height').value, 10) || 0;
	var set = true;
	if (boxh + boxw === 0) {
		boxh = 350;
		boxw = 770;
		set = false;
	}
	return { w: boxw, h: boxh, set: set };
}

function showImageAds() {
	var obj = document.getElementById('adcampaign_image');
	var val = obj ? obj.options[obj.selectedIndex].value : '';
	if (val && val !== '') {
		var dim = adsPreviewDimensions();
		adsPreviewPopup('banner image', dim.w, dim.h, function (doc) {
			var p = doc.createElement('p');
			var img = doc.createElement('img');
			img.src = encodeURI(adsPath + val);
			img.alt = '';
			img.style.border = '0';
			if (dim.set) {
				img.width = dim.w;
				img.height = dim.h;
			}
			p.appendChild(img);
			doc.body.appendChild(p);
		});
	}
}

function showHtmlAds() {
	var val = getFieldById('adcampaign_html').value;
	if (val && val !== '') {
		var dim = adsPreviewDimensions();
		adsPreviewPopup('HTML banner', dim.w, dim.h, function (doc) {
			var iframe = doc.createElement('iframe');
			iframe.setAttribute('sandbox', '');
			iframe.style.border = '1px solid #000000';
			iframe.style.width = dim.set ? dim.w + 'px' : '100%';
			iframe.style.height = dim.set ? dim.h + 'px' : '350px';
			iframe.srcdoc = val;
			doc.body.appendChild(iframe);
		});
	}
}

function showVideoAds() {
	var obj = document.getElementById('adcampaign_video');
	var val = obj ? obj.options[obj.selectedIndex].value : '';
	if (val && val !== '') {
		var dim = adsPreviewDimensions();
		adsPreviewPopup('video banner', dim.w, dim.h, function (doc) {
			var p = doc.createElement('p');
			var video = doc.createElement('video');
			video.src = encodeURI(adsPath + val);
			video.autoplay = true;
			video.muted = true;
			video.loop = true;
			video.playsInline = true;
			video.controls = true;
			video.style.background = '#000';
			if (dim.set) {
				video.style.width = dim.w + 'px';
				video.style.height = dim.h + 'px';
				video.style.objectFit = 'contain';
			} else {
				video.style.maxWidth = '100%';
				video.style.height = 'auto';
			}
			p.appendChild(video);
			doc.body.appendChild(p);
		});
	}
}

function showHtml5Ads() {
	var obj = document.getElementById('adcampaign_html5');
	var val = obj ? obj.options[obj.selectedIndex].value : '';
	if (val && val !== '') {
		var dim = adsPreviewDimensions();
		adsPreviewPopup('HTML5 banner', dim.w, dim.h, function (doc) {
			var p = doc.createElement('p');
			var iframe = doc.createElement('iframe');
			iframe.src = encodeURI(adsPath + val);
			iframe.setAttribute('sandbox', 'allow-scripts allow-popups allow-popups-to-escape-sandbox');
			iframe.setAttribute('scrolling', 'no');
			iframe.style.border = '0';
			iframe.style.overflow = 'hidden';
			iframe.style.width = dim.set ? dim.w + 'px' : '100%';
			iframe.style.height = dim.set ? dim.h + 'px' : '350px';
			p.appendChild(iframe);
			doc.body.appendChild(p);
		});
	}
}
