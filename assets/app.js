const { createApp } = Vue;

createApp({
  data() {
    return {
      dbs: [],
      tables: [],
      backups: [],
      selectedDb: "",
      selectedTable: "",
      selectedBackup: null,

      backupTableInput: "",

      restoreMode: "new",
      newDbName: "",
      existingDb: "",

      manageDbName: "",
      manageTableDb: "",
      manageTableName: "",

      loading: {
        dbs: false,
        tables: false,
        backups: false,
        action: false
      },

      message: { type: "", text: "" }
    };
  },

  mounted() {
    this.refreshAll();
  },

  methods: {
    setMessage(type, text) {
      this.message = { type, text };
      if (type === "success") {
        setTimeout(() => (this.message = { type: "", text: "" }), 5000);
      }
    },

    async apiGet(url) {
      const res = await fetch(url, { method: "GET" });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Request failed");
      return data;
    },

    async apiPost(url, payload) {
      const res = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload || {})
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.error || "Request failed");
      return data;
    },

    async refreshAll() {
      await Promise.all([this.loadDatabases(), this.loadBackups()]);
      if (this.selectedDb) {
        await this.loadTables();
      }
    },

    async loadDatabases() {
      this.loading.dbs = true;
      try {
        const data = await this.apiGet("api/databases.php");
        this.dbs = data.databases || [];
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.dbs = false;
      }
    },

    async selectDb(db) {
      this.selectedDb = db;
      this.selectedTable = "";
      this.backupTableInput = "";
      await this.loadTables();
    },

    async loadTables() {
      if (!this.selectedDb) return;
      this.loading.tables = true;
      try {
        const data = await this.apiGet(`api/tables.php?db=${encodeURIComponent(this.selectedDb)}`);
        this.tables = data.tables || [];
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.tables = false;
      }
    },

    async loadBackups() {
      this.loading.backups = true;
      try {
        const data = await this.apiGet("api/databases.php?mode=backups");
        this.backups = data.backups || [];
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.backups = false;
      }
    },

    selectBackup(b) {
      this.selectedBackup = b;
    },

    async backupDatabase() {
      if (!this.selectedDb) return;
      if (!confirm(`Backup entire database '${this.selectedDb}'?`)) return;

    
      this.loading.action = true;
      try {
        const data = await this.apiPost("api/backup.php", {
          db: this.selectedDb,
          table: ""
        });
        this.setMessage("success", `Backup created: ${data.filename}`);
        await this.loadBackups();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async backupTable() {
      if (!this.selectedDb || !this.backupTableInput) return;
      if (!confirm(`Backup table '${this.selectedDb}.${this.backupTableInput}'?`)) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/backup.php", {
          db: this.selectedDb,
          table: this.backupTableInput
        });
        this.setMessage("success", `Backup created: ${data.filename}`);
        await this.loadBackups();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },
    async deleteBackup() {
      if (!this.selectedBackup) return;

      if (!confirm(`Delete backup file '${this.selectedBackup.filename}'?`)) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/delete_backup.php", {
          filename: this.selectedBackup.filename
        });
        this.setMessage("success", data.message);
        this.selectedBackup = null;
        await this.loadBackups();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async restoreNow() {
      if (!this.selectedBackup) return;

      let targetDb = "";
      if (this.restoreMode === "new") {
        targetDb = this.newDbName.trim();
        if (!targetDb) return this.setMessage("error", "Please enter a new database name.");
      } else {
        targetDb = this.existingDb.trim();
        if (!targetDb) return this.setMessage("error", "Please select an existing database.");
      }

      if (!confirm(`Restore '${this.selectedBackup.filename}' into '${targetDb}'? This may overwrite existing data.`)) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/restore.php", {
          filename: this.selectedBackup.filename,
          mode: this.restoreMode,
          targetDb
        });
        this.setMessage("success", data.message || "Restore complete.");
        await this.refreshAll();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async createDb() {
      if (!this.manageDbName) return;
      this.loading.action = true;
      try {
        const data = await this.apiPost("api/manage.php", {
          action: "create_db",
          db: this.manageDbName
        });
        this.setMessage("success", data.message);
        await this.loadDatabases();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async dropDb() {
      if (!this.manageDbName) return;
      if (!confirm(`DROP database '${this.manageDbName}'?`)) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/manage.php", {
          action: "drop_db",
          db: this.manageDbName
        });
        this.setMessage("success", data.message);
        if (this.selectedDb === this.manageDbName) {
          this.selectedDb = "";
          this.tables = [];
        }
        await this.refreshAll();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async createTable() {
      if (!this.manageTableDb || !this.manageTableName) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/manage.php", {
          action: "create_table",
          db: this.manageTableDb,
          table: this.manageTableName
        });
        this.setMessage("success", data.message);
        if (this.selectedDb === this.manageTableDb) await this.loadTables();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    },

    async dropTable() {
      if (!this.manageTableDb || !this.manageTableName) return;
      if (!confirm(`DROP table '${this.manageTableDb}.${this.manageTableName}'?`)) return;

      this.loading.action = true;
      try {
        const data = await this.apiPost("api/manage.php", {
          action: "drop_table",
          db: this.manageTableDb,
          table: this.manageTableName
        });
        this.setMessage("success", data.message);
        if (this.selectedDb === this.manageTableDb) await this.loadTables();
      } catch (e) {
        this.setMessage("error", e.message);
      } finally {
        this.loading.action = false;
      }
    }
  }
}).mount("#app");
