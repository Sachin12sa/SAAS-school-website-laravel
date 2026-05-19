<style>
    .account-page {
        min-height: calc(100vh - 120px);
    }

    .account-hero {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 22px;
        color: var(--vs-text-primary, #111827);
    }

    .account-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .account-title-icon {
        width: 58px;
        height: 58px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, .54);
        border: 1px solid rgba(148, 163, 184, .28);
        box-shadow: 0 16px 34px rgba(15, 23, 42, .18);
        font-size: 1.55rem;
    }

    html.dark .account-title-icon {
        background: rgba(255, 255, 255, .18);
        border-color: rgba(255, 255, 255, .28);
    }

    .account-title h1 {
        margin: 0;
        font-weight: 800;
        letter-spacing: 0;
        color: var(--vs-text-primary, #111827);
    }

    .account-title p {
        margin: 3px 0 0;
        color: var(--vs-text-secondary, #374151);
        font-weight: 600;
    }

    html.dark .account-title h1 {
        color: #f8fafc;
    }

    html.dark .account-title p {
        color: rgba(255, 255, 255, .78);
    }

    .account-panel {
        background: var(--vs-glass-bg);
        border: 1px solid var(--vs-glass-border);
        border-radius: 18px;
        box-shadow: var(--vs-glass-shadow);
        backdrop-filter: blur(22px) saturate(180%);
        -webkit-backdrop-filter: blur(22px) saturate(180%);
        overflow: hidden;
    }

    .account-panel-head {
        padding: 18px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, .36);
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 800;
        color: #111827;
    }

    html.dark .account-panel-head {
        color: #f8fafc;
        border-bottom-color: rgba(255, 255, 255, .1);
    }

    .account-panel-body {
        padding: 22px;
    }

    .account-avatar-card {
        text-align: center;
        padding: 28px 22px;
    }

    .account-avatar {
        width: 124px;
        height: 124px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid rgba(255, 255, 255, .78);
        box-shadow: 0 16px 34px rgba(15, 23, 42, .28);
    }

    .account-avatar-fallback {
        width: 124px;
        height: 124px;
        border-radius: 50%;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: 900;
        color: #fff;
        border: 4px solid rgba(255, 255, 255, .78);
        box-shadow: 0 16px 34px rgba(15, 23, 42, .28);
    }

    .account-avatar-upload {
        margin-top: -34px;
        margin-left: 82px;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        border: 2px solid rgba(255, 255, 255, .92);
        cursor: pointer;
        box-shadow: 0 10px 22px rgba(15, 23, 42, .22);
    }

    .account-meta-row {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        border-top: 1px solid rgba(148, 163, 184, .22);
        padding: 10px 0;
        font-size: .9rem;
    }

    .account-section-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .setting-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }

    .setting-toggle {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 14px;
        border-radius: 14px;
        background: rgba(255, 255, 255, .34);
        border: 1px solid rgba(255, 255, 255, .38);
    }

    html.dark .setting-toggle {
        background: rgba(255, 255, 255, .06);
        border-color: rgba(255, 255, 255, .1);
    }

    @media (max-width: 991px) {
        .account-hero {
            align-items: flex-start;
            flex-direction: column;
        }

        .account-section-grid,
        .setting-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
