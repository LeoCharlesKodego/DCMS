param(
    [int]$Port = 8800
)

# Opens DCMS on this Host PC in the default browser.
Start-Process "http://127.0.0.1:$Port/"
