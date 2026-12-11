(function () {
  "use strict";

  const config = window.ZJFCloudMedia;
  if (!config) return;

  function request(action, data) {
    const body = new URLSearchParams({ action, nonce: config.nonce, ...(data || {}) });
    return fetch(config.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString(),
    }).then(async (response) => {
      const result = await response.json().catch(() => null);
      if (!response.ok || !result || !result.success) {
        throw new Error(result?.data?.message || `HTTP ${response.status}`);
      }
      return result.data;
    });
  }

  const testButton = document.querySelector("#zjf-test-connection");
  if (testButton) {
    testButton.addEventListener("click", async () => {
      const output = document.querySelector("#zjf-test-result");
      testButton.disabled = true;
      output.className = "zjf-inline-status";
      output.textContent = config.i18n.working;
      try {
        const data = await request("zjf_cloud_test");
        output.classList.add("is-success");
        output.textContent = data.message;
      } catch (error) {
        output.classList.add("is-error");
        output.textContent = error.message;
      } finally {
        testButton.disabled = false;
      }
    });
  }

  const replaceButton = document.querySelector("#zjf-replace-urls");
  const domainInput = document.querySelector("#zjf-domain-id");
  if (replaceButton && domainInput) {
    replaceButton.addEventListener("click", async () => {
      const domainId = domainInput.value.trim();
      const output = document.querySelector("#zjf-replace-status");
      if (!domainId) {
        output.className = "zjf-inline-status zjf-block-status is-error";
        output.textContent = "请先填写新的自定义域名 ID。";
        domainInput.focus();
        return;
      }
      if (!window.confirm("将把所有已迁移图片及文章正文中的旧图片 URL 切换到新域名。此操作会修改文章内容，确定继续吗？")) {
        return;
      }

      let offset = 0;
      let total = 0;
      let processed = 0;
      let updatedUploads = 0;
      let updatedPosts = 0;
      let replacedUrls = 0;
      let targetDomain = "";
      const errors = [];
      replaceButton.disabled = true;
      output.className = "zjf-inline-status zjf-block-status";
      output.textContent = "正在验证新域名并准备替换…";

      try {
        do {
          const data = await request("zjf_cloud_replace_urls", { domainId, offset });
          total = data.total;
          processed += data.processed;
          updatedUploads += data.updatedUploads;
          updatedPosts += data.updatedPosts;
          replacedUrls += data.replacedUrls;
          targetDomain = data.domain || targetDomain;
          if (data.errors?.length) errors.push(...data.errors);
          offset = data.nextOffset;
          output.textContent = `正在替换：已扫描 ${processed}/${total} 个媒体附件，已更新 ${updatedUploads} 张云端图片…`;
        } while (processed < total);

        if (errors.length) {
          output.classList.add("is-error");
          output.textContent = `替换完成，但有 ${errors.length} 项失败。已更新 ${updatedUploads} 张云端图片、${updatedPosts} 篇文章。首个错误：${errors[0]}`;
        } else {
          output.classList.add("is-success");
          output.textContent = `替换完成：已切换到 ${targetDomain}，更新 ${updatedUploads} 张云端图片、${updatedPosts} 篇文章中的 ${replacedUrls} 个图片地址。`;
        }
      } catch (error) {
        output.classList.add("is-error");
        output.textContent = `${config.i18n.failed}：${error.message}`;
      } finally {
        replaceButton.disabled = false;
      }
    });
  }

  const startButton = document.querySelector("#zjf-start-migration");
  const pauseButton = document.querySelector("#zjf-pause-migration");
  let running = false;
  let initialTotal = 0;
  let completed = 0;

  async function migrate() {
    if (!running) return;
    const status = document.querySelector("#zjf-migration-status");
    const errors = document.querySelector("#zjf-migration-errors");
    const progress = document.querySelector(".zjf-progress");
    try {
      const data = await request("zjf_cloud_migrate_batch");
      if (!initialTotal) initialTotal = data.total;
      completed += data.succeeded;
      if (data.errors?.length) {
        const list = document.createElement("ul");
        data.errors.forEach((message) => {
          const item = document.createElement("li");
          item.textContent = message;
          list.appendChild(item);
        });
        errors.appendChild(list);
      }
      const percent = initialTotal ? Math.min(100, Math.round((completed / initialTotal) * 100)) : 100;
      progress.hidden = false;
      progress.querySelector("span").style.width = `${percent}%`;
      status.textContent = `本次成功 ${completed} 张，剩余约 ${data.remaining} 张。`;
      if (data.remaining > 0 && data.processed > 0 && data.succeeded > 0) {
        window.setTimeout(migrate, 300);
      } else {
        running = false;
        startButton.disabled = false;
        pauseButton.disabled = true;
        status.textContent = data.remaining === 0 ? config.i18n.complete : "迁移已停止：剩余图片存在错误，请检查上方信息后重试。";
      }
    } catch (error) {
      running = false;
      startButton.disabled = false;
      pauseButton.disabled = true;
      status.textContent = `${config.i18n.failed}：${error.message}`;
    }
  }

  if (startButton && pauseButton) {
    startButton.addEventListener("click", () => {
      running = true;
      initialTotal = 0;
      completed = 0;
      document.querySelector("#zjf-migration-errors").innerHTML = "";
      startButton.disabled = true;
      pauseButton.disabled = false;
      migrate();
    });
    pauseButton.addEventListener("click", () => {
      running = false;
      startButton.disabled = false;
      pauseButton.disabled = true;
      document.querySelector("#zjf-migration-status").textContent = "已暂停，可以稍后继续。";
    });
  }

  document.addEventListener("click", async (event) => {
    const link = event.target.closest(".zjf-upload-one");
    if (!link) return;
    event.preventDefault();
    const original = link.textContent;
    link.textContent = config.i18n.working;
    link.style.pointerEvents = "none";
    try {
      const data = await request("zjf_cloud_upload_one", { attachmentId: link.dataset.attachmentId });
      link.textContent = data.message;
      window.setTimeout(() => window.location.reload(), 700);
    } catch (error) {
      window.alert(`${config.i18n.failed}：${error.message}`);
      link.textContent = original;
      link.style.pointerEvents = "";
    }
  });
})();

